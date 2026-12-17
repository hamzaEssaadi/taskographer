<?php

use App\Enums\EmployeeType;
use App\Models\Employee;
use App\Models\User;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;

test('user can log in via api and receives a token', function () {
    $user = User::factory()->create(['password' => 'secret-password']);

    $response = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'secret-password',
    ]);

    $response->assertOk()
        ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'is_admin', 'employee_type', 'full_name']])
        ->assertJsonPath('user.email', $user->email);
});

test('api login includes employee type when user has an employee profile', function () {
    $user = User::factory()->create(['password' => 'secret-password']);
    Employee::factory()->for($user)->create(['type' => EmployeeType::FieldWorker]);

    $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'secret-password',
    ])->assertJsonPath('user.employee_type', EmployeeType::FieldWorker->value);
});

test('api login fails with invalid credentials', function () {
    $user = User::factory()->create(['password' => 'secret-password']);

    $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

test('authenticated user can fetch their profile', function () {
    $user = User::factory()->create();
    $token = (string) JWTAuth::fromUser($user);

    $this->withToken($token)
        ->getJson('/api/me')
        ->assertOk()
        ->assertJsonPath('user.id', $user->id)
        ->assertJsonPath('user.email', $user->email);
});

test('unauthenticated requests to protected endpoints return 401', function (string $method, string $uri) {
    $this->json($method, $uri)->assertUnauthorized();
})->with([
    ['GET', '/api/me'],
    ['POST', '/api/logout'],
]);

test('user can log out via api', function () {
    $user = User::factory()->create();
    $token = (string) JWTAuth::fromUser($user);

    $this->withToken($token)
        ->postJson('/api/logout')
        ->assertOk()
        ->assertJsonPath('message', 'Logged out.');
});
