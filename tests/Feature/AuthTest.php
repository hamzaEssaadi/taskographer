<?php

use App\Enums\EmployeeType;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;

function employeeUser(EmployeeType $type, string $password = 'secret-password'): array
{
    $user = User::factory()->create(['password' => $password]);
    $employee = Employee::factory()->for($user)->create(['type' => $type]);

    return [$user, $employee];
}

test('login page can be viewed', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('Auth/Login'));
});

test('admin can log in and is redirected to employees page', function () {
    $admin = User::factory()->admin()->create(['password' => 'secret-password']);

    $response = $this->post(route('login.store'), [
        'email' => $admin->email,
        'password' => 'secret-password',
    ]);

    $response->assertRedirect(route('employees.index'));
    $response->assertCookie('jwt_token');
});

test('employee can log in and is redirected to dashboard', function (EmployeeType $type) {
    [$user] = employeeUser($type);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'secret-password',
    ]);

    $response->assertRedirect(route('dashboard'));
    $response->assertCookie('jwt_token');
})->with([EmployeeType::Supervisor, EmployeeType::FieldWorker]);

test('user cannot log in with invalid password', function () {
    $admin = User::factory()->create(['password' => 'secret-password']);

    $response = $this->post(route('login.store'), [
        'email' => $admin->email,
        'password' => 'wrong-password',
    ]);

    $response->assertSessionHasErrors('email');
});

test('authenticated admin is redirected to employees page', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('home'))
        ->assertRedirect(route('employees.index'));
});

test('authenticated employee is redirected to dashboard', function (EmployeeType $type) {
    [$user, $employee] = employeeUser($type);
    $token = (string) JWTAuth::fromUser($user);

    $this->withUnencryptedCookie('jwt_token', $token)
        ->get(route('home'))
        ->assertRedirect(route('dashboard'));
})->with([EmployeeType::Supervisor, EmployeeType::FieldWorker]);

test('user can log out', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('logout'))
        ->assertRedirect(route('home'));
});

test('forgot password page can be viewed', function () {
    $this->get(route('password.request'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('Auth/ForgotPassword'));
});

test('password reset link is sent to existing user', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertRedirect()
        ->assertSessionHas('success');

    Notification::assertSentTo($user, ResetPassword::class);
});

test('password reset link request for unknown email still succeeds', function () {
    Notification::fake();

    $this->post(route('password.email'), ['email' => 'nobody@example.com'])
        ->assertRedirect()
        ->assertSessionHas('success');

    Notification::assertNothingSent();
});

test('user can reset password with valid token and is logged in', function (EmployeeType $type) {
    [$user] = employeeUser($type, 'old-password');
    $token = Password::broker()->createToken($user);

    $response = $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-secret-password',
        'password_confirmation' => 'new-secret-password',
    ]);

    $response->assertCookie('jwt_token');
    $response->assertRedirect($user->is_admin ? route('employees.index') : route('dashboard'));

    expect(Hash::check('new-secret-password', $user->fresh()->password))->toBeTrue();
})->with([EmployeeType::Supervisor, EmployeeType::FieldWorker]);

test('password cannot be reset with invalid token', function () {
    $user = User::factory()->create();

    $this->post(route('password.update'), [
        'token' => 'invalid-token',
        'email' => $user->email,
        'password' => 'new-secret-password',
        'password_confirmation' => 'new-secret-password',
    ])->assertSessionHasErrors('email');
});
