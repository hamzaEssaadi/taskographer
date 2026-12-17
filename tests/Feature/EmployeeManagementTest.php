<?php

use App\Enums\EmployeeType;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

function withEmployeeJwt(TestCase $test, Employee $employee): TestCase
{
    return $test->withUnencryptedCookie('jwt_token', (string) JWTAuth::fromUser($employee->user));
}

function actingAsAdmin(TestCase $test): TestCase
{
    return $test->actingAs(User::factory()->admin()->create());
}

test('employees page can be viewed by admin', function () {
    $response = actingAsAdmin($this)->get(route('employees.index'));

    $response->assertOk();
    $response->assertInertia(fn (AssertableInertia $page) => $page
        ->component('Employees/Index')
        ->has('employees')
        ->has('types'));
});

test('employee create page can be viewed by admin', function () {
    actingAsAdmin($this)->get(route('employees.create'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Employees/Create')
            ->has('types'));
});

test('employee edit page can be viewed by admin', function () {
    $employee = Employee::factory()->create();

    actingAsAdmin($this)->get(route('employees.edit', $employee))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Employees/Edit')
            ->where('employee.id', $employee->id)
            ->has('types'));
});

test('guests are redirected from employees page', function () {
    $this->get(route('employees.index'))->assertRedirect(route('home'));
});

test('non-admin employees cannot manage employees', function (EmployeeType $type) {
    $employee = Employee::factory()->create(['type' => $type]);

    withEmployeeJwt($this, $employee)->get(route('employees.index'))->assertForbidden();
    withEmployeeJwt($this, $employee)->get(route('employees.create'))->assertForbidden();
    withEmployeeJwt($this, $employee)->post(route('employees.store'), [])->assertForbidden();
})->with([EmployeeType::Supervisor, EmployeeType::FieldWorker]);

test('an employee account can be added', function () {
    $response = actingAsAdmin($this)->post(route('employees.store'), [
        'full_name' => 'Jane Doe',
        'phone' => '+1 555 0100',
        'job_title' => 'Project manager',
        'email' => 'jane@example.com',
        'type' => 'supervisor',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ]);

    $response->assertRedirect();

    $employee = Employee::where('full_name', 'Jane Doe')->sole();

    expect($employee->type->value)->toBe('supervisor')
        ->and($employee->user->email)->toBe('jane@example.com')
        ->and($employee->user->is_admin)->toBeFalse()
        ->and(Hash::check('secret-password', $employee->user->password))->toBeTrue();
});

test('employee fields are required', function () {
    $response = actingAsAdmin($this)->post(route('employees.store'), []);

    $response->assertSessionHasErrors([
        'full_name',
        'phone',
        'job_title',
        'email',
        'type',
        'password',
    ]);
});

test('employee email must be unique', function () {
    User::factory()->create(['email' => 'jane@example.com']);

    $response = actingAsAdmin($this)->post(route('employees.store'), [
        'full_name' => 'Jane Doe',
        'phone' => '+1 555 0100',
        'job_title' => 'Project manager',
        'email' => 'jane@example.com',
        'type' => 'field_worker',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ]);

    $response->assertSessionHasErrors('email');
});

test('employee type must be valid', function () {
    $response = actingAsAdmin($this)->post(route('employees.store'), [
        'full_name' => 'Jane Doe',
        'phone' => '+1 555 0100',
        'job_title' => 'Project manager',
        'email' => 'jane@example.com',
        'type' => 'admin',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ]);

    $response->assertSessionHasErrors('type');
});

test('an employee can be updated', function () {
    $employee = Employee::factory()->create();

    $response = actingAsAdmin($this)->put(route('employees.update', $employee), [
        'full_name' => 'Jane Smith',
        'phone' => '+1 555 0199',
        'job_title' => 'Site supervisor',
        'email' => 'jane.smith@example.com',
        'type' => 'supervisor',
        'password' => '',
        'password_confirmation' => '',
    ]);

    $response->assertRedirect();

    $employee->refresh();

    expect($employee->full_name)->toBe('Jane Smith')
        ->and($employee->job_title)->toBe('Site supervisor')
        ->and($employee->type->value)->toBe('supervisor')
        ->and($employee->user->email)->toBe('jane.smith@example.com')
        ->and($employee->user->name)->toBe('Jane Smith');
});

test('employee password is only updated when provided', function () {
    $employee = Employee::factory()->create();

    $payload = [
        'full_name' => $employee->full_name,
        'phone' => $employee->phone,
        'job_title' => $employee->job_title,
        'email' => $employee->user->email,
        'type' => $employee->type->value,
    ];

    actingAsAdmin($this)->put(route('employees.update', $employee), $payload + [
        'password' => 'new-secret-password',
        'password_confirmation' => 'new-secret-password',
    ]);

    $passwordAfterChange = $employee->user->refresh()->password;

    expect(Hash::check('new-secret-password', $passwordAfterChange))->toBeTrue();

    actingAsAdmin($this)->put(route('employees.update', $employee), $payload);

    expect($employee->user->refresh()->password)->toBe($passwordAfterChange);
});

test('blank password with stray confirmation shows a validation error', function () {
    $employee = Employee::factory()->create();
    $passwordHash = $employee->user->password;

    $response = actingAsAdmin($this)->put(route('employees.update', $employee), [
        'full_name' => $employee->full_name,
        'phone' => $employee->phone,
        'job_title' => $employee->job_title,
        'email' => $employee->user->email,
        'type' => $employee->type->value,
        'password' => '',
        'password_confirmation' => 'dummy-text',
    ]);

    $response->assertSessionHasErrors('password');
    expect($employee->user->refresh()->password)->toBe($passwordHash);
});

test('employee email must be unique on update', function () {
    $employee = Employee::factory()->create();
    User::factory()->create(['email' => 'taken@example.com']);

    $response = actingAsAdmin($this)->put(route('employees.update', $employee), [
        'full_name' => $employee->full_name,
        'phone' => $employee->phone,
        'job_title' => $employee->job_title,
        'email' => 'taken@example.com',
        'type' => $employee->type->value,
    ]);

    $response->assertSessionHasErrors('email');
});

test('an employee can be removed', function () {
    $employee = Employee::factory()->create();
    $userId = $employee->user_id;

    $response = actingAsAdmin($this)->delete(route('employees.destroy', $employee));

    $response->assertRedirect();
    $this->assertDatabaseMissing('employees', ['id' => $employee->id]);
    $this->assertDatabaseMissing('users', ['id' => $userId]);
});
