<?php

namespace App\Http\Controllers;

use App\Enums\EmployeeType;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show the dashboard with the tasks assigned to the current employee.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $employee = $user->employee;

        $tasks = $employee
            ? Task::query()
                ->whereHas('assignees', fn ($query) => $query->where('employees.id', $employee->id))
                ->with(['reports' => fn ($query) => $query
                    ->where('employee_id', $employee->id)
                    ->with('media')])
                ->latest()
                ->paginate(12)
            : new LengthAwarePaginator([], 0, 12);

        return Inertia::render('Dashboard', [
            'tasks' => $tasks,
            'canManageTasks' => $user->is_admin
                || $employee?->type === EmployeeType::Supervisor,
        ]);
    }
}
