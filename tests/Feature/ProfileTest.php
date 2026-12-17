<?php

use App\Enums\EmployeeType;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

function withUserJwt(TestCase $test, User $user): TestCase
{
    return $test->withUnencryptedCookie('jwt_token', (string) JWTAuth::fromUser($user));
}

test('profile page can be viewed by employee', function (EmployeeType $type) {
    $user = User::factory()->create();
    Employee::factory()->for($user)->create(['type' => $type]);

    $response = withUserJwt($this, $user)->get(route('profile.edit'));

    $response->assertOk();
    $response->assertInertia(fn (AssertableInertia $page) => $page
        ->component('Profile')
        ->has('employee'));
})->with([EmployeeType::Supervisor, EmployeeType::FieldWorker]);

test('profile page can be viewed by admin', function () {
    $admin = User::factory()->admin()->create();

    $response = withUserJwt($this, $admin)->get(route('profile.edit'));

    $response->assertOk();
    $response->assertInertia(fn (AssertableInertia $page) => $page
        ->component('Profile')
        ->where('employee', null));
});

test('employee can update their profile', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->for($user)->create();

    $response = withUserJwt($this, $user)->put(route('profile.update'), [
        'full_name' => 'Updated Name',
        'email' => 'updated@example.com',
        'phone' => '+1 555 7777',
        'job_title' => 'Lead technician',
    ]);

    $response->assertRedirect();

    $employee->refresh();

    expect($employee->full_name)->toBe('Updated Name')
        ->and($employee->phone)->toBe('+1 555 7777')
        ->and($employee->job_title)->toBe('Lead technician')
        ->and($user->refresh()->name)->toBe('Updated Name')
        ->and($user->email)->toBe('updated@example.com');
});

test('admin can update their profile without employee fields', function () {
    $admin = User::factory()->admin()->create();

    $response = withUserJwt($this, $admin)->put(route('profile.update'), [
        'full_name' => 'Owner Name',
        'email' => 'owner@example.com',
    ]);

    $response->assertRedirect();

    expect($admin->refresh()->name)->toBe('Owner Name')
        ->and($admin->email)->toBe('owner@example.com');
});

test('profile password is only updated when provided', function () {
    $user = User::factory()->create();
    Employee::factory()->for($user)->create();
    $passwordHash = $user->password;

    withUserJwt($this, $user)->put(route('profile.update'), [
        'full_name' => $user->employee->full_name,
        'email' => $user->email,
        'phone' => $user->employee->phone,
        'job_title' => $user->employee->job_title,
        'password' => '',
        'password_confirmation' => 'dummy-text',
    ])->assertSessionHasErrors('password');

    expect($user->refresh()->password)->toBe($passwordHash);

    withUserJwt($this, $user)->put(route('profile.update'), [
        'full_name' => $user->employee->full_name,
        'email' => $user->email,
        'phone' => $user->employee->phone,
        'job_title' => $user->employee->job_title,
        'password' => 'brand-new-password',
        'password_confirmation' => 'brand-new-password',
    ])->assertRedirect();

    expect(Hash::check('brand-new-password', $user->refresh()->password))->toBeTrue();
});

test('guests are redirected from profile', function () {
    $this->get(route('profile.edit'))->assertRedirect(route('home'));
    $this->put(route('profile.update'), [])->assertRedirect(route('home'));
});
