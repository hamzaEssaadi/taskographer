<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class TaskReportController extends Controller
{
    /**
     * Submit or update the authenticated employee's report for a task.
     */
    public function store(Request $request, Task $task): RedirectResponse
    {
        $employee = $request->user()->employee;

        abort_unless(
            $employee && $task->assignees()->where('employees.id', $employee->id)->exists(),
            403,
        );

        $validated = $request->validate([
            'description' => ['required', 'string'],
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

        $report = $task->reports()->where('employee_id', $employee->id)->first()
            ?? $task->reports()->make(['employee_id' => $employee->id]);

        $report->description = $validated['description'];

        if (isset($validated['latitude'], $validated['longitude'])) {
            $report->latitude = $validated['latitude'];
            $report->longitude = $validated['longitude'];
            $report->accuracy = $validated['accuracy'] ?? null;
        }

        $report->is_mock_location = (bool) ($validated['mocked'] ?? false);
        $report->evaluateLocation($task);
        $report->save();

        $files = $request->file('photos', []);

        foreach ($files as $file) {
            $report->addMedia($file)->toMediaCollection('photos');
        }

        $audioFiles = $request->file('audios', []);

        foreach ($audioFiles as $file) {
            $report->addMedia($file)->toMediaCollection('audios');
        }

        return back()->with('success', 'Report submitted.');
    }

    /**
     * Remove a single photo from the authenticated employee's report.
     */
    public function destroyPhoto(Request $request, Task $task, Media $media): RedirectResponse
    {
        return $this->destroyMedia($request, $task, $media, 'photos', 'Photo removed.');
    }

    /**
     * Remove a single audio recording from the authenticated employee's report.
     */
    public function destroyAudio(Request $request, Task $task, Media $media): RedirectResponse
    {
        return $this->destroyMedia($request, $task, $media, 'audios', 'Audio removed.');
    }

    /**
     * Remove a media item that belongs to the authenticated employee's report.
     */
    private function destroyMedia(
        Request $request,
        Task $task,
        Media $media,
        string $collection,
        string $message,
    ): RedirectResponse {
        $employee = $request->user()->employee;

        $report = $task->reports()->where('employee_id', $employee?->id)->first();

        abort_unless(
            $report && $media->model_type === TaskReport::class
                && $media->model_id === $report->id
                && $media->collection_name === $collection,
            404,
        );

        $media->delete();

        return back()->with('success', $message);
    }
}
