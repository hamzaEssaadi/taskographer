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
