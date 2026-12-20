<?php

namespace App\Http\Controllers\Api;

use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Models\Employee;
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
                ->with([
                    'reports' => fn ($query) => $query
                        ->where('employee_id', $employee->id)
                        ->with('media'),
                    'assignees' => fn ($query) => $query
                        ->where('employees.id', $employee->id)
                        ->select('employees.id')
                        ->withPivot('status'),
                ])
                ->latest()
                ->get()
                ->map(fn (Task $task) => $this->taskPayload($task))
            : collect();

        return response()->json(['tasks' => $tasks]);
    }

    /**
     * Update the authenticated employee's status on an assigned task,
     * then recompute the task's aggregate status.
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

        $task->assignees()->updateExistingPivot($employee->id, ['status' => $validated['status']]);
        $task->syncStatus();
        $this->loadViewerRelations($task, $employee);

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
            'employee_status' => $task->assignees->first()?->pivot?->status ?? TaskStatus::Pending->value,
            'location_lat' => $task->location_lat,
            'location_lng' => $task->location_lng,
            'location_radius' => $task->location_radius,
            'reports' => $task->reports
                ->map(fn (TaskReport $report) => $this->reportPayload($report))
                ->values(),
        ];
    }

    /**
     * Eager-load the relations needed to serialize a task for one employee.
     */
    private function loadViewerRelations(Task $task, Employee $employee): void
    {
        $task->load([
            'reports' => fn ($query) => $query
                ->where('employee_id', $employee->id)
                ->with('media'),
            'assignees' => fn ($query) => $query
                ->where('employees.id', $employee->id)
                ->select('employees.id')
                ->withPivot('status'),
        ]);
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
            'photo_thumbnails' => $report->photo_thumbnails,
            'photo_ids' => $report->photo_ids,
            'audio_urls' => $report->audio_urls,
            'audio_ids' => $report->audio_ids,
            'created_at' => $report->created_at?->toIso8601String(),
            'updated_at' => $report->updated_at?->toIso8601String(),
        ];
    }
}
