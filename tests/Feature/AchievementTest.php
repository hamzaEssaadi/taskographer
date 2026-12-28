<?php

use App\Enums\EmployeeType;
use App\Models\Employee;
use App\Models\Task;
use App\Models\TaskReport;
use App\Models\User;
use Inertia\Testing\AssertableInertia;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

function withAchievementAuth(TestCase $test, User $user): TestCase
{
    return $test->withUnencryptedCookie('jwt_token', (string) JWTAuth::fromUser($user));
}

function achievementManagerUser(): User
{
    $user = User::factory()->create();
    Employee::factory()->for($user)->create(['type' => EmployeeType::Supervisor]);

    return $user;
}

function achievementFieldWorker(): array
{
    $user = User::factory()->create();
    $employee = Employee::factory()->for($user)->create(['type' => EmployeeType::FieldWorker]);

    return [$user, $employee];
}

test('achievements page lists only tasks with submitted reports', function () {
    $manager = achievementManagerUser();

    $submitted = Task::factory()->create(['title' => 'Submitted task']);
    TaskReport::factory()->for($submitted)->create();

    Task::factory()->create(['title' => 'No reports yet']);

    withAchievementAuth($this, $manager)
        ->get(route('achievements.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Achievements/Index')
            ->has('tasks.data', 1)
            ->where('tasks.data.0.title', 'Submitted task')
            ->where('tasks.data.0.reports_count', 1));
});

test('achievement details page shows task reports and assignees', function () {
    $manager = achievementManagerUser();
    [, $employee] = achievementFieldWorker();

    $task = Task::factory()->create();
    $task->assignees()->attach($employee->id);
    TaskReport::factory()->for($task)->for($employee)->create([
        'latitude' => 33.57,
        'longitude' => -7.59,
        'distance_m' => 120,
    ]);

    withAchievementAuth($this, $manager)
        ->get(route('achievements.show', $task))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Achievements/Show')
            ->where('task.id', $task->id)
            ->has('task.reports', 1)
            ->where('task.reports.0.latitude', 33.57)
            ->has('task.assignees', 1));
});

test('field workers cannot view achievements', function () {
    [$user] = achievementFieldWorker();
    $task = Task::factory()->create();

    withAchievementAuth($this, $user)->get(route('achievements.index'))->assertForbidden();
    withAchievementAuth($this, $user)->get(route('achievements.show', $task))->assertForbidden();
});
