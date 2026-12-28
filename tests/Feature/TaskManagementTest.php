<?php

use App\Enums\EmployeeType;
use App\Models\Employee;
use App\Models\Task;
use App\Models\TaskReport;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

function withJwtAuth(TestCase $test, User $user): TestCase
{
    return $test->withUnencryptedCookie('jwt_token', (string) JWTAuth::fromUser($user));
}

function managerUser(bool $admin = false, EmployeeType $type = EmployeeType::Supervisor): User
{
    $user = User::factory()->create(['is_admin' => $admin]);
    Employee::factory()->for($user)->create(['type' => $type]);

    return $user;
}

function fieldWorker(): array
{
    $user = User::factory()->create();
    $employee = Employee::factory()->for($user)->create(['type' => EmployeeType::FieldWorker]);

    return [$user, $employee];
}

test('tasks page can be viewed by admin', function () {
    $admin = User::factory()->admin()->create();

    withJwtAuth($this, $admin)->get(route('tasks.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Tasks/Index')
            ->has('tasks'));
});

test('task create page can be viewed by admin and supervisor', function () {
    $admin = User::factory()->admin()->create();

    withJwtAuth($this, $admin)->get(route('tasks.create'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Tasks/Create')
            ->has('employees')
            ->has('priorities')
            ->has('recurrences'));

    $supervisor = managerUser();

    withJwtAuth($this, $supervisor)->get(route('tasks.create'))->assertOk();
});

test('field workers cannot view task create or edit pages', function () {
    [$user] = fieldWorker();
    $task = Task::factory()->create();

    withJwtAuth($this, $user)->get(route('tasks.create'))->assertForbidden();
    withJwtAuth($this, $user)->get(route('tasks.edit', $task))->assertForbidden();
});

test('task edit page shows the task and form props', function () {
    $admin = User::factory()->admin()->create();
    $task = Task::factory()->create(['title' => 'Existing task']);

    withJwtAuth($this, $admin)->get(route('tasks.edit', $task))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Tasks/Edit')
            ->where('task.id', $task->id)
            ->has('employees')
            ->has('priorities')
            ->has('recurrences'));
});

test('a task can be updated', function () {
    $admin = User::factory()->admin()->create();
    [, $employee] = fieldWorker();
    $task = Task::factory()->create(['title' => 'Old title', 'priority' => 'normal']);
    $task->assignees()->attach($employee->id);

    $response = withJwtAuth($this, $admin)->put(route('tasks.update', $task), [
        'title' => 'New title',
        'due_date' => '2026-12-31',
        'priority' => 'urgent',
        'employee_ids' => [$employee->id],
    ]);

    $response->assertRedirect(route('tasks.index'));

    $task->refresh();

    expect($task->title)->toBe('New title')
        ->and($task->priority->value)->toBe('urgent')
        ->and($task->assignees)->toHaveCount(1);
});

test('tasks page can be viewed by supervisor', function () {
    $supervisor = managerUser();

    withJwtAuth($this, $supervisor)->get(route('tasks.index'))->assertOk();
});

test('field workers cannot manage tasks', function () {
    [$user] = fieldWorker();

    withJwtAuth($this, $user)->get(route('tasks.index'))->assertForbidden();
    withJwtAuth($this, $user)->post(route('tasks.store'), [])->assertForbidden();
});

test('a task can be created and assigned to multiple employees', function () {
    $admin = User::factory()->admin()->create();
    [, $employeeA] = fieldWorker();
    [, $employeeB] = fieldWorker();

    $response = withJwtAuth($this, $admin)->post(route('tasks.store'), [
        'title' => 'Inspect wiring',
        'description' => 'Check the north site panel',
        'due_date' => '2026-12-31',
        'priority' => 'high',
        'employee_ids' => [$employeeA->id, $employeeB->id],
    ]);

    $response->assertRedirect();

    $task = Task::where('title', 'Inspect wiring')->sole();

    expect($task->priority->value)->toBe('high')
        ->and($task->created_by)->toBe($admin->id)
        ->and($task->assignees)->toHaveCount(2)
        ->and($task->assignees->pluck('id')->sort()->values()->all())
        ->toBe(collect([$employeeA->id, $employeeB->id])->sort()->values()->all());
});

test('task fields are required', function () {
    $admin = User::factory()->admin()->create();

    $response = withJwtAuth($this, $admin)->post(route('tasks.store'), []);

    $response->assertSessionHasErrors(['title', 'due_date', 'priority', 'employee_ids']);
});

test('a task location area is saved and validated', function () {
    $admin = User::factory()->admin()->create();
    [, $employee] = fieldWorker();

    $payload = [
        'title' => 'Site inspection',
        'due_date' => '2026-12-31',
        'priority' => 'normal',
        'employee_ids' => [$employee->id],
        'location_lat' => 48.8566137,
        'location_lng' => 2.3522219,
        'location_radius' => 1500,
    ];

    withJwtAuth($this, $admin)->post(route('tasks.store'), $payload)->assertRedirect();

    $task = Task::where('title', 'Site inspection')->sole();

    expect((float) $task->location_lat)->toBe(48.8566137)
        ->and((float) $task->location_lng)->toBe(2.3522219)
        ->and($task->location_radius)->toBe(1500);

    withJwtAuth($this, $admin)->put(route('tasks.update', $task), [
        ...$payload,
        'location_lat' => null,
        'location_lng' => null,
        'location_radius' => null,
    ])->assertRedirect();

    $task->refresh();

    expect($task->location_lat)->toBeNull()
        ->and($task->location_lng)->toBeNull()
        ->and($task->location_radius)->toBeNull();
});

test('location fields reject out of range values', function () {
    $admin = User::factory()->admin()->create();

    $response = withJwtAuth($this, $admin)->post(route('tasks.store'), [
        'title' => 'Bad location',
        'due_date' => '2026-12-31',
        'priority' => 'normal',
        'employee_ids' => [1],
        'location_lat' => 95,
        'location_lng' => 200,
        'location_radius' => 5,
    ]);

    $response->assertSessionHasErrors(['location_lat', 'location_lng', 'location_radius']);
});

test('dashboard shows only tasks assigned to the employee', function () {
    [$user, $employee] = fieldWorker();
    [, $otherEmployee] = fieldWorker();

    $assigned = Task::factory()->create();
    $assigned->assignees()->attach($employee->id);

    $other = Task::factory()->create();
    $other->assignees()->attach($otherEmployee->id);

    withJwtAuth($this, $user)->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Dashboard')
            ->has('tasks.data', 1)
            ->where('tasks.data.0.id', $assigned->id)
            ->where('canManageTasks', false));
});

test('supervisor dashboard shows manage tasks flag', function () {
    $supervisor = managerUser();

    withJwtAuth($this, $supervisor)->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('canManageTasks', true));
});

test('an assigned employee can submit a report with photos', function () {
    Storage::fake('public');

    [$user, $employee] = fieldWorker();
    $task = Task::factory()->create();
    $task->assignees()->attach($employee->id);

    $response = withJwtAuth($this, $user)->post(route('tasks.report.store', $task), [
        'description' => 'Replaced the faulty breaker.',
        'photos' => [UploadedFile::fake()->image('before.jpg'), UploadedFile::fake()->image('after.jpg')],
    ]);

    $response->assertRedirect();

    $report = TaskReport::where('task_id', $task->id)->where('employee_id', $employee->id)->sole();

    expect($report->description)->toBe('Replaced the faulty breaker.')
        ->and($report->getMedia('photos'))->toHaveCount(2)
        ->and($report->photo_urls)->toHaveCount(2)
        ->and($report->photo_thumbnails)->toHaveCount(2);
});

test('an assigned employee can submit and remove report audio recordings', function () {
    Storage::fake('public');

    [$user, $employee] = fieldWorker();
    $task = Task::factory()->create();
    $task->assignees()->attach($employee->id);

    withJwtAuth($this, $user)->post(route('tasks.report.store', $task), [
        'description' => 'Voice notes',
        'audios' => [
            UploadedFile::fake()->create('one.m4a', 100, 'audio/mp4'),
            UploadedFile::fake()->create('two.m4a', 100, 'audio/mp4'),
        ],
    ])->assertRedirect();

    $report = TaskReport::where('task_id', $task->id)->where('employee_id', $employee->id)->sole();

    expect($report->getMedia('audios'))->toHaveCount(2)
        ->and($report->audio_urls)->toHaveCount(2)
        ->and($report->audio_ids)->toHaveCount(2);

    $mediaId = $report->getMedia('audios')->first()->id;

    withJwtAuth($this, $user)
        ->delete(route('tasks.report.audio.destroy', ['task' => $task, 'media' => $mediaId]))
        ->assertRedirect();

    expect($report->fresh()->getMedia('audios'))->toHaveCount(1);
});

test('a non-assigned employee cannot submit a report', function () {
    [$user] = fieldWorker();
    $task = Task::factory()->create();

    withJwtAuth($this, $user)->post(route('tasks.report.store', $task), [
        'description' => 'Should not work',
    ])->assertForbidden();
});

test('submitting a report twice updates it instead of duplicating', function () {
    [$user, $employee] = fieldWorker();
    $task = Task::factory()->create();
    $task->assignees()->attach($employee->id);

    withJwtAuth($this, $user)->post(route('tasks.report.store', $task), [
        'description' => 'First report',
    ]);

    withJwtAuth($this, $user)->post(route('tasks.report.store', $task), [
        'description' => 'Updated report',
    ]);

    $reports = TaskReport::where('task_id', $task->id)->where('employee_id', $employee->id)->get();

    expect($reports)->toHaveCount(1)
        ->and($reports->first()->description)->toBe('Updated report');
});

test('guests are redirected from tasks', function () {
    $this->get(route('tasks.index'))->assertRedirect(route('home'));
    $this->get(route('dashboard'))->assertRedirect(route('home'));
});

test('creating a recurring task generates instances with the same details and assignees', function () {
    $admin = User::factory()->admin()->create();
    [, $employee] = fieldWorker();

    withJwtAuth($this, $admin)->post(route('tasks.store'), [
        'title' => 'Daily site check',
        'due_date' => now()->toDateString(),
        'priority' => 'high',
        'recurrence' => 'daily',
        'recurrence_ends_on' => now()->addDays(4)->toDateString(),
        'employee_ids' => [$employee->id],
    ])->assertRedirect();

    $template = Task::where('title', 'Daily site check')->whereNull('parent_task_id')->sole();
    $instances = $template->instances()->orderBy('due_date')->get();

    expect($instances)->toHaveCount(4)
        ->and($instances->first()->due_date->toDateString())->toBe(now()->addDay()->toDateString())
        ->and($instances->last()->due_date->toDateString())->toBe(now()->addDays(4)->toDateString())
        ->and($instances->first()->priority->value)->toBe('high')
        ->and($instances->first()->assignees->pluck('id')->all())->toBe([$employee->id]);
});

test('every x days recurrence requires an interval', function () {
    $admin = User::factory()->admin()->create();
    [, $employee] = fieldWorker();

    withJwtAuth($this, $admin)->post(route('tasks.store'), [
        'title' => 'Interval task',
        'priority' => 'normal',
        'recurrence' => 'every_x_days',
        'employee_ids' => [$employee->id],
    ])->assertSessionHasErrors('recurrence_interval');
});

test('every x days recurrence spaces instances by the interval', function () {
    $admin = User::factory()->admin()->create();
    [, $employee] = fieldWorker();

    withJwtAuth($this, $admin)->post(route('tasks.store'), [
        'title' => 'Interval task',
        'due_date' => now()->toDateString(),
        'priority' => 'normal',
        'recurrence' => 'every_x_days',
        'recurrence_interval' => 10,
        'recurrence_ends_on' => now()->addDays(25)->toDateString(),
        'employee_ids' => [$employee->id],
    ])->assertRedirect();

    $template = Task::where('title', 'Interval task')->whereNull('parent_task_id')->sole();
    $dates = $template->instances()->orderBy('due_date')->pluck('due_date')->map->toDateString()->all();

    expect($dates)->toBe([
        now()->addDays(10)->toDateString(),
        now()->addDays(20)->toDateString(),
    ]);
});

test('deleting a recurring template deletes its instances', function () {
    $admin = User::factory()->admin()->create();
    [, $employee] = fieldWorker();

    withJwtAuth($this, $admin)->post(route('tasks.store'), [
        'title' => 'Weekly report',
        'due_date' => now()->toDateString(),
        'priority' => 'normal',
        'recurrence' => 'weekly',
        'recurrence_weekday' => 1,
        'employee_ids' => [$employee->id],
    ])->assertRedirect();

    $template = Task::where('title', 'Weekly report')->whereNull('parent_task_id')->sole();
    expect($template->instances()->count())->toBeGreaterThan(0);

    withJwtAuth($this, $admin)->delete(route('tasks.destroy', $template))->assertRedirect();

    expect(Task::where('parent_task_id', $template->id)->count())->toBe(0);
});

test('the generate recurring command does not duplicate instances', function () {
    $admin = User::factory()->admin()->create();
    [, $employee] = fieldWorker();

    withJwtAuth($this, $admin)->post(route('tasks.store'), [
        'title' => 'Monthly audit',
        'due_date' => now()->toDateString(),
        'priority' => 'normal',
        'recurrence' => 'monthly',
        'recurrence_day_of_month' => 15,
        'employee_ids' => [$employee->id],
    ])->assertRedirect();

    $template = Task::where('title', 'Monthly audit')->whereNull('parent_task_id')->sole();
    $before = $template->instances()->count();

    $this->artisan('tasks:generate-recurring')->assertSuccessful();

    expect($template->instances()->count())->toBe($before);
});

test('weekly recurrence generates instances on the selected weekday', function () {
    $admin = User::factory()->admin()->create();
    [, $employee] = fieldWorker();

    withJwtAuth($this, $admin)->post(route('tasks.store'), [
        'title' => 'Monday sync',
        'due_date' => now()->toDateString(),
        'priority' => 'normal',
        'recurrence' => 'weekly',
        'recurrence_weekday' => 1,
        'recurrence_ends_on' => now()->addDays(21)->toDateString(),
        'employee_ids' => [$employee->id],
    ])->assertRedirect();

    $template = Task::where('title', 'Monday sync')->whereNull('parent_task_id')->sole();
    $dates = $template->instances()->orderBy('due_date')->pluck('due_date');

    expect($dates)->not->toBeEmpty()
        ->and($dates->every(fn ($date) => $date->dayOfWeek === 1))->toBeTrue();
});

test('monthly recurrence generates instances on the selected day of month', function () {
    $admin = User::factory()->admin()->create();
    [, $employee] = fieldWorker();

    withJwtAuth($this, $admin)->post(route('tasks.store'), [
        'title' => 'Month end report',
        'due_date' => now()->toDateString(),
        'priority' => 'normal',
        'recurrence' => 'monthly',
        'recurrence_day_of_month' => 15,
        'recurrence_ends_on' => now()->addDays(70)->toDateString(),
        'employee_ids' => [$employee->id],
    ])->assertRedirect();

    $template = Task::where('title', 'Month end report')->whereNull('parent_task_id')->sole();
    $dates = $template->instances()->orderBy('due_date')->pluck('due_date');

    expect($dates)->not->toBeEmpty()
        ->and($dates->every(fn ($date) => $date->day === 15))->toBeTrue();
});

test('weekly recurrence requires a weekday', function () {
    $admin = User::factory()->admin()->create();
    [, $employee] = fieldWorker();

    withJwtAuth($this, $admin)->post(route('tasks.store'), [
        'title' => 'Weekly task',
        'due_date' => now()->toDateString(),
        'priority' => 'normal',
        'recurrence' => 'weekly',
        'employee_ids' => [$employee->id],
    ])->assertSessionHasErrors('recurrence_weekday');
});
