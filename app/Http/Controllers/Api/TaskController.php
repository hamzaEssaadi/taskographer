<?php

namespace App\Http\Controllers\Api;

use App\Enums\TaskPriority;
use App\Enums\TaskRecurrence;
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
                    'media',
                    'creator:id,name',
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
     * Create a spontaneous task assigned to the authenticated employee.
     */
    public function store(Request $request): JsonResponse
    {
        $employee = $request->user()->employee;

        abort_unless($employee !== null, 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'due_date' => ['nullable', 'date'],
            'photos' => ['nullable', 'array'],
            'photos.*' => ['image', 'max:10240'],
            'audios' => ['nullable', 'array'],
            'audios.*' => [
                'file',
                'max:20480',
                'mimetypes:audio/webm,video/webm,audio/ogg,application/ogg,audio/mpeg,audio/mp3,audio/mp4,video/mp4,audio/x-m4a,audio/m4a,audio/aac,audio/x-aac,audio/aacp,audio/x-hx-aac-adts,audio/wav,audio/x-wav,audio/wave,audio/flac,audio/x-flac,video/3gpp,video/3gpp2,video/x-m4v,application/octet-stream',
            ],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
            'mocked' => ['nullable', 'boolean'],
        ]);

        $mocked = (bool) ($validated['mocked'] ?? false);
        $hasLocation = isset($validated['latitude'], $validated['longitude']) && ! $mocked;

        $task = Task::create([
            'created_by' => $request->user()->id,
            'is_spontaneous' => true,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'due_date' => $validated['due_date'] ?? null,
            'priority' => TaskPriority::Normal,
            'recurrence' => TaskRecurrence::None,
            'location_lat' => $hasLocation ? $validated['latitude'] : null,
            'location_lng' => $hasLocation ? $validated['longitude'] : null,
        ]);

        $task->assignees()->sync([$employee->id]);

        // Spontaneous tasks are self-reported on creation: an automatic
        // report marks the work as done and validated right away.
        $report = $task->reports()->make([
            'employee_id' => $employee->id,
            'description' => $validated['description'] ?? 'Spontaneous task completed.',
        ]);

        if ($hasLocation) {
            $report->latitude = $validated['latitude'];
            $report->longitude = $validated['longitude'];
            $report->accuracy = $validated['accuracy'] ?? null;
        }

        $report->is_mock_location = $mocked;
        $report->evaluateLocation($task);
        $report->save();

        $task->assignees()->updateExistingPivot($employee->id, ['status' => TaskStatus::Validated->value]);
        $task->syncStatus();

        foreach ($request->file('photos', []) as $file) {
            $report->addMedia($file)->toMediaCollection('photos');
        }

        foreach ($request->file('audios', []) as $file) {
            $report->addMedia($file)->toMediaCollection('audios');
        }

        $this->loadViewerRelations($task, $employee);

        return response()->json(['task' => $this->taskPayload($task)], 201);
    }

    /**
     * Delete a spontaneous task created by the authenticated employee.
     */
    public function destroy(Request $request, Task $task): JsonResponse
    {
        $employee = $request->user()->employee;

        abort_unless(
            $task->is_spontaneous
                && $employee
                && $task->assignees()->where('employees.id', $employee->id)->exists(),
            403,
        );

        $task->delete();

        return response()->json(['message' => 'Task deleted.']);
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
            'is_spontaneous' => $task->is_spontaneous,
            'created_by' => $task->created_by,
            'creator_name' => $task->creator?->name,
            'title' => $task->title,
            'description' => $task->description,
            'due_date' => $task->due_date?->toDateString(),
            'priority' => $task->priority->value,
            'status' => $task->status->value,
            'employee_status' => $task->assignees->first()?->pivot?->status ?? TaskStatus::Pending->value,
            'location_lat' => $task->location_lat,
            'location_lng' => $task->location_lng,
            'location_radius' => $task->location_radius,
            'photo_urls' => $task->photo_urls,
            'photo_thumbnails' => $task->photo_thumbnails,
            'audio_urls' => $task->audio_urls,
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
            'creator:id,name',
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
            'latitude' => $report->latitude,
            'longitude' => $report->longitude,
            'accuracy' => $report->accuracy,
            'distance_m' => $report->distance_m,
            'is_mock_location' => $report->is_mock_location,
            'location_flagged' => $report->location_flagged,
            'created_at' => $report->created_at?->toIso8601String(),
            'updated_at' => $report->updated_at?->toIso8601String(),
        ];
    }
}
