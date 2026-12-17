<?php

namespace App\Http\Controllers;

use App\Enums\EmployeeType;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeController extends Controller
{
    /**
     * Display a listing of the employees.
     */
    public function index(): Response
    {
        return Inertia::render('Employees/Index', [
            'employees' => Employee::query()->with('user:id,email')->latest()->get(),
            'types' => EmployeeType::options(),
        ]);
    }

    /**
     * Show the form for creating a new employee.
     */
    public function create(): Response
    {
        return Inertia::render('Employees/Create', [
            'types' => EmployeeType::options(),
        ]);
    }

    /**
     * Show the form for editing the specified employee.
     */
    public function edit(Employee $employee): Response
    {
        return Inertia::render('Employees/Edit', [
            'employee' => $employee->load('user:id,email'),
            'types' => EmployeeType::options(),
        ]);
    }

    /**
     * Store a newly created employee in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'job_title' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'type' => ['required', Rule::enum(EmployeeType::class)],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['full_name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);

            Employee::create([
                'user_id' => $user->id,
                'full_name' => $validated['full_name'],
                'phone' => $validated['phone'],
                'job_title' => $validated['job_title'],
                'type' => $validated['type'],
            ]);
        });

        return redirect()->route('employees.index')->with('success', 'Employee added.');
    }

    /**
     * Update the specified employee in storage.
     */
    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'job_title' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($employee->user_id),
            ],
            'type' => ['required', Rule::enum(EmployeeType::class)],
            'password' => ['nullable', 'required_with:password_confirmation', 'string', 'min:8', 'confirmed'],
        ]);

        DB::transaction(function () use ($validated, $employee) {
            $employee->update([
                'full_name' => $validated['full_name'],
                'phone' => $validated['phone'],
                'job_title' => $validated['job_title'],
                'type' => $validated['type'],
            ]);

            $userData = [
                'name' => $validated['full_name'],
                'email' => $validated['email'],
            ];

            if (! empty($validated['password'])) {
                $userData['password'] = $validated['password'];
            }

            $employee->user->update($userData);
        });

        return redirect()->route('employees.index')->with('success', 'Employee updated.');
    }

    /**
     * Remove the specified employee from storage.
     */
    public function destroy(Employee $employee): RedirectResponse
    {
        $employee->delete();
        $employee->user?->delete();

        return back()->with('success', 'Employee removed.');
    }
}
