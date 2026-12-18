<?php

namespace App\Http\Controllers\Api;

use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TaskReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    /**
     * List the tasks assigned to the authenticated employee.
     */
    public function index(Request $request): JsonResponse
    {
        $employee = $request->user()->employee;

        $tasks = $employee
            ? Task::query()
                ->whereHas('assignees', fn ($query) => $query->where('employees.id', $employee->id))
                ->with(['reports' => fn ($query) => $query->where('employee_id', $employee->id)])
                ->latest()
                ->get()
                ->map(fn (Task $task) => $this->taskPayload($task))
            : collect();

        return response()->json(['tasks' => $tasks]);
    }

    /**
     * Update the status of a task assigned to the authenticated employee.
     */
    public function updateStatus(Request $request, Task $task): JsonResponse
    {
        $employee = $request->user()->employee;

        abort_unless(
            $employee && $task->assignees()->where('employees.id', $employee->id)->exists(),
            403,
        );

        $validated = $request->validate([
            'status' => ['required', Rule::enum(TaskStatus::class)],
        ]);

        $task->update(['status' => $validated['status']]);
        $task->load(['reports' => fn ($query) => $query->where('employee_id', $employee->id)]);

        return response()->json([
            'task' => $this->taskPayload($task),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function taskPayload(Task $task): array
    {
        return [
            'id' => $task->id,
            'title' => $task->title,
            'description' => $task->description,
            'due_date' => $task->due_date?->toDateString(),
            'priority' => $task->priority->value,
            'status' => $task->status->value,
            'location_lat' => $task->location_lat,
            'location_lng' => $task->location_lng,
            'location_radius' => $task->location_radius,
            'reports' => $task->reports
                ->map(fn (TaskReport $report) => $this->reportPayload($report))
                ->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function reportPayload(TaskReport $report): array
    {
        return [
            'id' => $report->id,
            'description' => $report->description,
            'photo_urls' => $report->photo_urls,
            'created_at' => $report->created_at?->toIso8601String(),
            'updated_at' => $report->updated_at?->toIso8601String(),
        ];
    }
}
