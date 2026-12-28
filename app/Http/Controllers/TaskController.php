<?php

namespace App\Http\Controllers;

use App\Enums\EmployeeType;
use App\Enums\TaskPriority;
use App\Enums\TaskRecurrence;
use App\Models\Employee;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TaskController extends Controller
{
    /**
     * Display a listing of all tasks.
     */
    public function index(): Response
    {
        return Inertia::render('Tasks/Index', [
            'tasks' => Task::query()
                ->where('is_spontaneous', false)
                ->with([
                    'assignees' => fn ($query) => $query
                        ->select('id', 'full_name', 'job_title', 'type'),
                    'creator:id,name',
                ])
                ->latest()
                ->paginate(12),
        ]);
    }

    /**
     * Show the form for creating a new task.
     */
    public function create(): Response
    {
        return Inertia::render('Tasks/Create', $this->formProps());
    }

    /**
     * Show the form for editing the specified task.
     */
    public function edit(Task $task): Response
    {
        $task->load([
            'assignees:id,full_name,job_title,type',
        ]);

        return Inertia::render('Tasks/Edit', [
            'task' => $task,
            ...$this->formProps(),
        ]);
    }

    /**
     * Props shared by the task create and edit pages.
     *
     * @return array<string, mixed>
     */
    private function formProps(): array
    {
        return [
            'employees' => Employee::query()
                ->select('id', 'full_name', 'job_title', 'type')
                ->where('type', EmployeeType::FieldWorker)
                ->latest()
                ->get(),
            'priorities' => TaskPriority::options(),
            'recurrences' => TaskRecurrence::options(),
        ];
    }

    /**
     * Store a newly created task in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateTask($request);
        $recurrence = $validated['recurrence'] ?? TaskRecurrence::None;

        DB::transaction(function () use ($validated, $request, $recurrence) {
            $task = Task::create([
                'created_by' => $request->user()->id,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'due_date' => $validated['due_date'] ?? null,
                'priority' => $validated['priority'],
                'recurrence' => $recurrence,
                'recurrence_interval' => $recurrence === TaskRecurrence::EveryXDays->value
                    ? $validated['recurrence_interval']
                    : null,
                'recurrence_weekday' => $recurrence === TaskRecurrence::Weekly->value
                    ? $validated['recurrence_weekday']
                    : null,
                'recurrence_day_of_month' => $recurrence === TaskRecurrence::Monthly->value
                    ? $validated['recurrence_day_of_month']
                    : null,
                'recurrence_ends_on' => $validated['recurrence_ends_on'] ?? null,
                'location_lat' => $validated['location_lat'] ?? null,
                'location_lng' => $validated['location_lng'] ?? null,
                'location_radius' => $validated['location_radius'] ?? null,
            ]);

            $task->assignees()->sync($validated['employee_ids']);
            $task->syncStatus();
            $task->generateUpcomingInstances();
        });

        return redirect()->route('tasks.index')->with('success', 'Task created.');
    }

    /**
     * Update the specified task in storage.
     */
    public function update(Request $request, Task $task): RedirectResponse
    {
        $validated = $this->validateTask($request);
        $recurrence = $validated['recurrence'] ?? TaskRecurrence::None;

        DB::transaction(function () use ($validated, $recurrence, $task) {
            $task->update([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'due_date' => $validated['due_date'] ?? null,
                'priority' => $validated['priority'],
                'recurrence' => $recurrence,
                'recurrence_interval' => $recurrence === TaskRecurrence::EveryXDays->value
                    ? $validated['recurrence_interval']
                    : null,
                'recurrence_weekday' => $recurrence === TaskRecurrence::Weekly->value
                    ? $validated['recurrence_weekday']
                    : null,
                'recurrence_day_of_month' => $recurrence === TaskRecurrence::Monthly->value
                    ? $validated['recurrence_day_of_month']
                    : null,
                'recurrence_ends_on' => $validated['recurrence_ends_on'] ?? null,
                'location_lat' => $validated['location_lat'] ?? null,
                'location_lng' => $validated['location_lng'] ?? null,
                'location_radius' => $validated['location_radius'] ?? null,
            ]);

            $task->assignees()->sync($validated['employee_ids']);
            $task->syncStatus();
        });

        return redirect()->route('tasks.index')->with('success', 'Task updated.');
    }

    /**
     * Remove the specified task from storage.
     */
    public function destroy(Task $task): RedirectResponse
    {
        DB::transaction(function () use ($task) {
            $task->instances()->delete();
            $task->delete();
        });

        return back()->with('success', 'Task deleted.');
    }

    /**
     * Validate task payload shared by store and update.
     *
     * @return array<string, mixed>
     */
    private function validateTask(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'due_date' => ['required', 'date'],
            'priority' => ['required', Rule::enum(TaskPriority::class)],
            'employee_ids' => ['required', 'array', 'min:1'],
            'employee_ids.*' => [
                'integer',
                Rule::exists('employees', 'id')->where('type', EmployeeType::FieldWorker->value),
            ],
            'recurrence' => ['nullable', Rule::enum(TaskRecurrence::class)],
            'recurrence_interval' => [
                'nullable',
                'integer',
                'min:1',
                'max:365',
                Rule::requiredIf(fn () => $request->input('recurrence') === TaskRecurrence::EveryXDays->value),
            ],
            'recurrence_ends_on' => ['nullable', 'date'],
            'location_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'location_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'location_radius' => ['nullable', 'integer', 'min:10', 'max:50000'],
            'recurrence_weekday' => [
                'nullable',
                'integer',
                'min:0',
                'max:6',
                Rule::requiredIf(fn () => $request->input('recurrence') === TaskRecurrence::Weekly->value),
            ],
            'recurrence_day_of_month' => [
                'nullable',
                'integer',
                'min:1',
                'max:31',
                Rule::requiredIf(fn () => $request->input('recurrence') === TaskRecurrence::Monthly->value),
            ],
        ], [
            'title.required' => 'Please enter a task title.',
            'due_date.required' => 'Please choose a due date.',
            'priority.required' => 'Please choose a priority.',
            'employee_ids.required' => 'Please assign the task to at least one employee.',
            'employee_ids.min' => 'Please assign the task to at least one employee.',
            'employee_ids.*.exists' => 'One of the selected employees no longer exists.',
            'recurrence_interval.required' => 'Please enter the number of days between repeats.',
            'recurrence_weekday.required' => 'Please choose the day of the week.',
            'recurrence_day_of_month.required' => 'Please choose the day of the month.',
        ]);
    }
}
