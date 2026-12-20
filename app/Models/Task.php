<?php

namespace App\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskRecurrence;
use App\Enums\TaskStatus;
use Carbon\CarbonInterface;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property int|null $parent_task_id
 * @property int $created_by
 * @property string $title
 * @property string|null $description
 * @property Carbon|null $due_date
 * @property TaskPriority $priority
 * @property TaskStatus $status
 * @property TaskRecurrence $recurrence
 * @property int|null $recurrence_interval
 * @property int|null $recurrence_weekday
 * @property int|null $recurrence_day_of_month
 * @property Carbon|null $recurrence_ends_on
 * @property float|null $location_lat
 * @property float|null $location_lng
 * @property int|null $location_radius
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    /**
     * How far ahead recurring instances are generated.
     */
    private const RECURRING_HORIZON_DAYS = 90;

    /**
     * Safety cap on instances created in a single generation run.
     */
    private const MAX_INSTANCES_PER_RUN = 500;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'parent_task_id',
        'created_by',
        'title',
        'description',
        'due_date',
        'priority',
        'status',
        'recurrence',
        'recurrence_interval',
        'recurrence_weekday',
        'recurrence_day_of_month',
        'recurrence_ends_on',
        'location_lat',
        'location_lng',
        'location_radius',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'priority' => TaskPriority::class,
            'status' => TaskStatus::class,
            'recurrence' => TaskRecurrence::class,
            'recurrence_weekday' => 'integer',
            'recurrence_day_of_month' => 'integer',
            'recurrence_ends_on' => 'date',
            'location_lat' => 'float',
            'location_lng' => 'float',
            'location_radius' => 'integer',
        ];
    }

    /**
     * The user who created this task.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * The recurring template this task was generated from, if any.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'parent_task_id');
    }

    /**
     * The recurring instances generated from this task.
     */
    public function instances(): HasMany
    {
        return $this->hasMany(Task::class, 'parent_task_id');
    }

    /**
     * The employees assigned to this task.
     */
    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'task_employee')->withPivot('status');
    }

    /**
     * The reports submitted for this task.
     */
    public function reports(): HasMany
    {
        return $this->hasMany(TaskReport::class);
    }

    /**
     * Recompute the aggregate status from assignees' pivot statuses.
     *
     * Blocked wins over pending; validated only when every assignee validated.
     */
    public function syncStatus(): void
    {
        $statuses = $this->assignees()
            ->pluck('task_employee.status')
            ->map(fn (string $status) => TaskStatus::from($status));

        $status = match (true) {
            $statuses->isEmpty() => TaskStatus::Pending,
            $statuses->contains(TaskStatus::Blocked) => TaskStatus::Blocked,
            $statuses->contains(TaskStatus::Pending) => TaskStatus::Pending,
            default => TaskStatus::Validated,
        };

        if ($this->status !== $status) {
            $this->forceFill(['status' => $status])->save();
        }
    }

    /**
     * Whether this task is a recurring template (not an instance).
     */
    public function isRecurringTemplate(): bool
    {
        return $this->parent_task_id === null && $this->recurrence !== TaskRecurrence::None;
    }

    /**
     * Generate upcoming recurring instances for this task up to the
     * recurrence end date or the rolling horizon, whichever comes first.
     */
    public function generateUpcomingInstances(): void
    {
        if (! $this->isRecurringTemplate()) {
            return;
        }

        $anchor = ($this->due_date ?? $this->created_at)->copy()->startOfDay();
        $latest = $this->instances()->max('due_date');
        $cursor = $latest ? Carbon::parse($latest)->startOfDay() : $anchor;

        $horizon = now()->addDays(self::RECURRING_HORIZON_DAYS)->startOfDay();

        if ($this->recurrence_ends_on !== null) {
            $horizon = $horizon->min($this->recurrence_ends_on->copy()->startOfDay());
        }

        $employeeIds = $this->assignees()->pluck('employees.id')->all();
        $created = 0;

        DB::transaction(function () use (&$cursor, &$created, $horizon, $employeeIds) {
            while ($created < self::MAX_INSTANCES_PER_RUN) {
                $next = $this->nextOccurrenceDate($cursor);

                if ($next->gt($horizon)) {
                    break;
                }

                $instance = new static([
                    'parent_task_id' => $this->id,
                    'created_by' => $this->created_by,
                    'title' => $this->title,
                    'description' => $this->description,
                    'due_date' => $next->toDateString(),
                    'priority' => $this->priority,
                    'recurrence' => TaskRecurrence::None,
                    'location_lat' => $this->location_lat,
                    'location_lng' => $this->location_lng,
                    'location_radius' => $this->location_radius,
                ]);
                $instance->save();
                $instance->assignees()->sync($employeeIds);

                $cursor = $next;
                $created++;
            }
        });
    }

    /**
     * Compute the next occurrence date after the given date.
     */
    private function nextOccurrenceDate(CarbonInterface $date): CarbonInterface
    {
        return match ($this->recurrence) {
            TaskRecurrence::Daily => $date->addDay(),
            TaskRecurrence::Weekly => $this->nextWeeklyDate($date),
            TaskRecurrence::Monthly => $this->nextMonthlyDate($date),
            TaskRecurrence::EveryXDays => $date->addDays($this->recurrence_interval ?? 1),
            TaskRecurrence::None => $date,
        };
    }

    /**
     * Next occurrence for a weekly recurrence: the selected weekday,
     * or one week later when no weekday was chosen.
     */
    private function nextWeeklyDate(CarbonInterface $date): CarbonInterface
    {
        if ($this->recurrence_weekday === null) {
            return $date->addWeek();
        }

        $daysAhead = ($this->recurrence_weekday - $date->dayOfWeek + 7) % 7;

        return $date->addDays($daysAhead === 0 ? 7 : $daysAhead);
    }

    /**
     * Next occurrence for a monthly recurrence: the selected day of
     * month (clamped to the month's length), or one month later.
     */
    private function nextMonthlyDate(CarbonInterface $date): CarbonInterface
    {
        $next = $date->addMonthNoOverflow();

        if ($this->recurrence_day_of_month === null) {
            return $next;
        }

        return $next->setDate(
            $next->year,
            $next->month,
            min($this->recurrence_day_of_month, $next->daysInMonth),
        );
    }
}
