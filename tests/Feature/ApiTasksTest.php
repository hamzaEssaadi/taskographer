<?php

use App\Enums\EmployeeType;
use App\Models\Employee;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;

function apiEmployeeUser(EmployeeType $type = EmployeeType::FieldWorker): array
{
    $user = User::factory()->create();
    $employee = Employee::factory()->for($user)->create(['type' => $type]);

    return [$user, $employee];
}

function apiToken(User $user): string
{
    return (string) JWTAuth::fromUser($user);
}

test('employee sees only tasks assigned to them', function () {
    [$user, $employee] = apiEmployeeUser();

    $assigned = Task::factory()->create(['title' => 'My task']);
    $assigned->assignees()->attach($employee->id);

    $otherEmployee = Employee::factory()->create();
    $unassigned = Task::factory()->create(['title' => 'Not mine']);
    $unassigned->assignees()->attach($otherEmployee->id);

    $this->withToken(apiToken($user))
        ->getJson('/api/tasks')
        ->assertOk()
        ->assertJsonCount(1, 'tasks')
        ->assertJsonPath('tasks.0.title', 'My task');
});

test('task payload includes the employee report', function () {
    [$user, $employee] = apiEmployeeUser();

    $task = Task::factory()->create();
    $task->assignees()->attach($employee->id);
    $task->reports()->create([
        'employee_id' => $employee->id,
        'description' => 'Done for the day',
    ]);

    $this->withToken(apiToken($user))
        ->getJson('/api/tasks')
        ->assertOk()
        ->assertJsonPath('tasks.0.reports.0.description', 'Done for the day');
});

test('user without an employee profile gets an empty task list', function () {
    $user = User::factory()->create();

    $this->withToken(apiToken($user))
        ->getJson('/api/tasks')
        ->assertOk()
        ->assertJsonCount(0, 'tasks');
});

test('employee can create a spontaneous task assigned to themselves', function () {
    [$user, $employee] = apiEmployeeUser();

    $this->withToken(apiToken($user))
        ->postJson('/api/tasks', [
            'title' => 'Fix the gate',
            'description' => 'Spotted on rounds',
            'due_date' => '2026-12-30',
            'priority' => 'urgent',
        ])
        ->assertCreated()
        ->assertJsonPath('task.title', 'Fix the gate')
        ->assertJsonPath('task.priority', 'normal')
        ->assertJsonPath('task.status', 'validated')
        ->assertJsonPath('task.employee_status', 'validated')
        ->assertJsonCount(1, 'task.reports');

    $task = Task::where('title', 'Fix the gate')->sole();

    expect($task->assignees()->pluck('employees.id')->all())->toBe([$employee->id])
        ->and($task->created_by)->toBe($user->id)
        ->and($task->reports()->count())->toBe(1);
});

test('employee can attach photos audio and gps to a spontaneous task', function () {
    Storage::fake('public');

    [$user, $employee] = apiEmployeeUser();

    $this->withToken(apiToken($user))
        ->post('/api/tasks', [
            'title' => 'Leak under sink',
            'photos' => [UploadedFile::fake()->image('leak.jpg')],
            'audios' => [UploadedFile::fake()->create('note.m4a', 100, 'audio/mp4')],
            'latitude' => 36.8065,
            'longitude' => 10.1815,
        ])
        ->assertCreated()
        ->assertJsonPath('task.reports.0.photo_urls', fn ($urls) => count($urls) === 1)
        ->assertJsonPath('task.reports.0.audio_urls', fn ($urls) => count($urls) === 1)
        ->assertJsonPath('task.location_lat', 36.8065)
        ->assertJsonPath('task.location_lng', 10.1815)
        ->assertJsonPath('task.reports.0.latitude', 36.8065)
        ->assertJsonPath('task.reports.0.longitude', 10.1815);
});

test('mocked gps is ignored when creating a task', function () {
    [$user] = apiEmployeeUser();

    $this->withToken(apiToken($user))
        ->postJson('/api/tasks', [
            'title' => 'Fake location task',
            'latitude' => 48.8566,
            'longitude' => 2.3522,
            'mocked' => true,
        ])
        ->assertCreated()
        ->assertJsonPath('task.location_lat', null)
        ->assertJsonPath('task.location_lng', null);
});

test('spontaneous task creation requires a title and an employee profile', function () {
    [$user] = apiEmployeeUser();

    $this->withToken(apiToken($user))
        ->postJson('/api/tasks', ['description' => 'No title'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('title');

    $plainUser = User::factory()->create();

    $this->withToken(apiToken($plainUser))
        ->postJson('/api/tasks', ['title' => 'No profile'])
        ->assertForbidden();
});

test('reporting on a spontaneous task marks it validated', function () {
    [$user, $employee] = apiEmployeeUser();

    $this->withToken(apiToken($user))
        ->postJson('/api/tasks', ['title' => 'Spontaneous'])
        ->assertCreated();

    $task = Task::where('title', 'Spontaneous')->sole();

    $this->withToken(apiToken($user))
        ->postJson("/api/tasks/{$task->id}/report", ['description' => 'Done on the spot'])
        ->assertOk()
        ->assertJsonPath('task.status', 'validated')
        ->assertJsonPath('task.employee_status', 'validated');
});

test('employee can delete their own spontaneous task', function () {
    [$user] = apiEmployeeUser();

    $this->withToken(apiToken($user))
        ->postJson('/api/tasks', ['title' => 'Doomed'])
        ->assertCreated();

    $task = Task::where('title', 'Doomed')->sole();

    $this->withToken(apiToken($user))
        ->deleteJson("/api/tasks/{$task->id}")
        ->assertOk();

    expect(Task::find($task->id))->toBeNull()
        ->and($task->reports()->count())->toBe(0);
});

test('employee cannot delete a manager-created task', function () {
    [$user] = apiEmployeeUser();

    $task = Task::factory()->create();

    $this->withToken(apiToken($user))
        ->deleteJson("/api/tasks/{$task->id}")
        ->assertForbidden();

    expect(Task::find($task->id))->not->toBeNull();
});

test('employee can submit a report for an assigned task', function () {
    [$user, $employee] = apiEmployeeUser();

    $task = Task::factory()->create();
    $task->assignees()->attach($employee->id);

    $this->withToken(apiToken($user))
        ->postJson("/api/tasks/{$task->id}/report", ['description' => 'Finished the wiring'])
        ->assertOk()
        ->assertJsonPath('task.reports.0.description', 'Finished the wiring');

    expect($task->reports()->where('employee_id', $employee->id)->count())->toBe(1);
});

test('employee can submit a report with gps coordinates', function () {
    [$user, $employee] = apiEmployeeUser();

    $task = Task::factory()->create();
    $task->assignees()->attach($employee->id);

    $this->withToken(apiToken($user))
        ->postJson("/api/tasks/{$task->id}/report", [
            'description' => 'On site',
            'latitude' => 36.8065,
            'longitude' => 10.1815,
            'accuracy' => 12.5,
        ])
        ->assertOk()
        ->assertJsonPath('task.reports.0.latitude', 36.8065)
        ->assertJsonPath('task.reports.0.longitude', 10.1815)
        ->assertJsonPath('task.reports.0.accuracy', 12.5);

    $report = $task->reports()->where('employee_id', $employee->id)->first();
    expect((float) $report->latitude)->toBe(36.8065);
});

test('report gps fields reject out of range values', function () {
    [$user, $employee] = apiEmployeeUser();

    $task = Task::factory()->create();
    $task->assignees()->attach($employee->id);

    $this->withToken(apiToken($user))
        ->postJson("/api/tasks/{$task->id}/report", [
            'description' => 'Bad coords',
            'latitude' => 95,
            'longitude' => 200,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['latitude', 'longitude']);
});

test('report inside the task geofence is not flagged', function () {
    [$user, $employee] = apiEmployeeUser();

    $task = Task::factory()->create([
        'location_lat' => 36.8,
        'location_lng' => 10.18,
        'location_radius' => 500,
    ]);
    $task->assignees()->attach($employee->id);

    $this->withToken(apiToken($user))
        ->postJson("/api/tasks/{$task->id}/report", [
            'description' => 'On site',
            'latitude' => 36.8005,
            'longitude' => 10.1805,
        ])
        ->assertOk()
        ->assertJsonPath('task.reports.0.location_flagged', false)
        ->assertJsonPath('task.reports.0.is_mock_location', false);
});

test('report outside the task geofence is flagged with distance', function () {
    [$user, $employee] = apiEmployeeUser();

    $task = Task::factory()->create([
        'location_lat' => 36.8,
        'location_lng' => 10.18,
        'location_radius' => 100,
    ]);
    $task->assignees()->attach($employee->id);

    $this->withToken(apiToken($user))
        ->postJson("/api/tasks/{$task->id}/report", [
            'description' => 'Far away',
            'latitude' => 48.8566,
            'longitude' => 2.3522,
        ])
        ->assertOk()
        ->assertJsonPath('task.reports.0.location_flagged', true)
        ->assertJsonPath('task.reports.0.distance_m', fn ($d) => $d > 1000000);
});

test('mocked gps fix flags the report', function () {
    [$user, $employee] = apiEmployeeUser();

    $task = Task::factory()->create();
    $task->assignees()->attach($employee->id);

    $this->withToken(apiToken($user))
        ->postJson("/api/tasks/{$task->id}/report", [
            'description' => 'Spoofed',
            'mocked' => true,
        ])
        ->assertOk()
        ->assertJsonPath('task.reports.0.is_mock_location', true)
        ->assertJsonPath('task.reports.0.location_flagged', true);
});

test('report without gps on a geolocated task is flagged', function () {
    [$user, $employee] = apiEmployeeUser();

    $task = Task::factory()->create([
        'location_lat' => 36.8,
        'location_lng' => 10.18,
    ]);
    $task->assignees()->attach($employee->id);

    $this->withToken(apiToken($user))
        ->postJson("/api/tasks/{$task->id}/report", ['description' => 'No gps'])
        ->assertOk()
        ->assertJsonPath('task.reports.0.location_flagged', true);
});

test('employee can submit a report with photos', function () {
    Storage::fake('public');

    [$user, $employee] = apiEmployeeUser();

    $task = Task::factory()->create();
    $task->assignees()->attach($employee->id);

    $this->withToken(apiToken($user))
        ->post("/api/tasks/{$task->id}/report", [
            'description' => 'With photos',
            'photos' => [UploadedFile::fake()->image('site.jpg')],
        ])
        ->assertOk()
        ->assertJsonPath('task.reports.0.photo_urls', fn ($urls) => count($urls) === 1);
});

test('employee can remove a photo from their report', function () {
    Storage::fake('public');

    [$user, $employee] = apiEmployeeUser();

    $task = Task::factory()->create();
    $task->assignees()->attach($employee->id);

    $this->withToken(apiToken($user))
        ->post("/api/tasks/{$task->id}/report", [
            'description' => 'With photos',
            'photos' => [UploadedFile::fake()->image('one.jpg'), UploadedFile::fake()->image('two.jpg')],
        ])
        ->assertOk();

    $report = $task->reports()->where('employee_id', $employee->id)->sole();
    $mediaId = $report->getMedia('photos')->first()->id;

    $this->withToken(apiToken($user))
        ->deleteJson("/api/tasks/{$task->id}/report/photos/{$mediaId}")
        ->assertOk()
        ->assertJsonPath('task.reports.0.photo_urls', fn ($urls) => count($urls) === 1);

    expect($report->fresh()->getMedia('photos'))->toHaveCount(1);
});

test('employee cannot remove a photo from another employee report', function () {
    Storage::fake('public');

    [$user, $employee] = apiEmployeeUser();
    [$otherUser, $otherEmployee] = apiEmployeeUser();

    $task = Task::factory()->create();
    $task->assignees()->attach([$employee->id, $otherEmployee->id]);

    $this->withToken(apiToken($otherUser))
        ->post("/api/tasks/{$task->id}/report", [
            'description' => 'Their report',
            'photos' => [UploadedFile::fake()->image('theirs.jpg')],
        ])
        ->assertOk();

    $otherReport = $task->reports()->where('employee_id', $otherEmployee->id)->sole();
    $mediaId = $otherReport->getMedia('photos')->first()->id;

    $this->withToken(apiToken($user))
        ->deleteJson("/api/tasks/{$task->id}/report/photos/{$mediaId}")
        ->assertNotFound();
});

test('employee can submit a report with audio recordings', function () {
    Storage::fake('public');

    [$user, $employee] = apiEmployeeUser();

    $task = Task::factory()->create();
    $task->assignees()->attach($employee->id);

    $this->withToken(apiToken($user))
        ->post("/api/tasks/{$task->id}/report", [
            'description' => 'Voice note',
            'audios' => [UploadedFile::fake()->create('note.m4a', 100, 'audio/mp4')],
        ])
        ->assertOk()
        ->assertJsonPath('task.reports.0.audio_urls', fn ($urls) => count($urls) === 1);
});

test('employee can remove an audio recording from their report', function () {
    Storage::fake('public');

    [$user, $employee] = apiEmployeeUser();

    $task = Task::factory()->create();
    $task->assignees()->attach($employee->id);

    $this->withToken(apiToken($user))
        ->post("/api/tasks/{$task->id}/report", [
            'description' => 'Voice notes',
            'audios' => [
                UploadedFile::fake()->create('one.m4a', 100, 'audio/mp4'),
                UploadedFile::fake()->create('two.m4a', 100, 'audio/mp4'),
            ],
        ])
        ->assertOk();

    $report = $task->reports()->where('employee_id', $employee->id)->sole();
    $mediaId = $report->getMedia('audios')->first()->id;

    $this->withToken(apiToken($user))
        ->deleteJson("/api/tasks/{$task->id}/report/audios/{$mediaId}")
        ->assertOk()
        ->assertJsonPath('task.reports.0.audio_urls', fn ($urls) => count($urls) === 1);

    expect($report->fresh()->getMedia('audios'))->toHaveCount(1);
});

test('media can only be removed through the endpoint for its collection', function () {
    Storage::fake('public');

    [$user, $employee] = apiEmployeeUser();

    $task = Task::factory()->create();
    $task->assignees()->attach($employee->id);

    $this->withToken(apiToken($user))
        ->post("/api/tasks/{$task->id}/report", [
            'description' => 'Mixed media',
            'photos' => [UploadedFile::fake()->image('site.jpg')],
            'audios' => [UploadedFile::fake()->create('note.m4a', 100, 'audio/mp4')],
        ])
        ->assertOk();

    $report = $task->reports()->where('employee_id', $employee->id)->sole();
    $photoId = $report->getMedia('photos')->first()->id;
    $audioId = $report->getMedia('audios')->first()->id;

    $this->withToken(apiToken($user))
        ->deleteJson("/api/tasks/{$task->id}/report/photos/{$audioId}")
        ->assertNotFound();

    $this->withToken(apiToken($user))
        ->deleteJson("/api/tasks/{$task->id}/report/audios/{$photoId}")
        ->assertNotFound();

    expect($report->fresh()->getMedia('photos'))->toHaveCount(1)
        ->and($report->fresh()->getMedia('audios'))->toHaveCount(1);
});

test('employee cannot report on a task that is not assigned to them', function () {
    [$user] = apiEmployeeUser();

    $task = Task::factory()->create();

    $this->withToken(apiToken($user))
        ->postJson("/api/tasks/{$task->id}/report", ['description' => 'Nope'])
        ->assertForbidden();
});

test('submitting a report again updates the existing report', function () {
    [$user, $employee] = apiEmployeeUser();

    $task = Task::factory()->create();
    $task->assignees()->attach($employee->id);
    $task->reports()->create(['employee_id' => $employee->id, 'description' => 'Old']);

    $this->withToken(apiToken($user))
        ->postJson("/api/tasks/{$task->id}/report", ['description' => 'Updated'])
        ->assertOk()
        ->assertJsonPath('task.reports.0.description', 'Updated');

    expect($task->reports()->count())->toBe(1);
});

test('assigned employee can change the task status', function (string $status) {
    [$user, $employee] = apiEmployeeUser();

    $task = Task::factory()->create();
    $task->assignees()->attach($employee->id);

    $this->withToken(apiToken($user))
        ->patchJson("/api/tasks/{$task->id}/status", ['status' => $status])
        ->assertOk()
        ->assertJsonPath('task.status', $status);

    expect($task->fresh()->status->value)->toBe($status);
})->with(['pending', 'validated', 'blocked']);

test('tasks default to pending status', function () {
    $task = Task::factory()->create();

    expect($task->fresh()->status->value)->toBe('pending');
});

test('employee cannot change status of a task not assigned to them', function () {
    [$user] = apiEmployeeUser();

    $task = Task::factory()->create();

    $this->withToken(apiToken($user))
        ->patchJson("/api/tasks/{$task->id}/status", ['status' => 'validated'])
        ->assertForbidden();
});

test('invalid status value is rejected', function () {
    [$user, $employee] = apiEmployeeUser();

    $task = Task::factory()->create();
    $task->assignees()->attach($employee->id);

    $this->withToken(apiToken($user))
        ->patchJson("/api/tasks/{$task->id}/status", ['status' => 'done'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('status');
});

test('task stays pending until every assignee validates', function () {
    [$userA, $employeeA] = apiEmployeeUser();
    [$userB, $employeeB] = apiEmployeeUser();

    $task = Task::factory()->create();
    $task->assignees()->attach([$employeeA->id, $employeeB->id]);

    $this->withToken(apiToken($userA))
        ->patchJson("/api/tasks/{$task->id}/status", ['status' => 'validated'])
        ->assertOk()
        ->assertJsonPath('task.employee_status', 'validated')
        ->assertJsonPath('task.status', 'pending');

    $this->withToken(apiToken($userB))
        ->patchJson("/api/tasks/{$task->id}/status", ['status' => 'validated'])
        ->assertOk()
        ->assertJsonPath('task.status', 'validated');
});

test('task becomes blocked when any assignee marks it blocked', function () {
    [$userA, $employeeA] = apiEmployeeUser();
    [$userB, $employeeB] = apiEmployeeUser();

    $task = Task::factory()->create();
    $task->assignees()->attach([$employeeA->id, $employeeB->id]);

    $this->withToken(apiToken($userA))
        ->patchJson("/api/tasks/{$task->id}/status", ['status' => 'validated'])
        ->assertOk();

    $this->withToken(apiToken($userB))
        ->patchJson("/api/tasks/{$task->id}/status", ['status' => 'blocked'])
        ->assertOk()
        ->assertJsonPath('task.status', 'blocked');
});
