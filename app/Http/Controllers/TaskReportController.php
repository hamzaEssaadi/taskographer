<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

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
            'photos.*' => ['image', 'max:5120'],
        ]);

        $photos = collect($request->file('photos', []))
            ->map(fn ($file) => $file->store('reports', 'public'))
            ->all();

        $report = $task->reports()->where('employee_id', $employee->id)->first();

        $data = ['description' => $validated['description']];

        if ($photos !== []) {
            if ($report?->photos) {
                Storage::disk('public')->delete($report->photos);
            }

            $data['photos'] = $photos;
        }

        if ($report) {
            $report->update($data);
        } else {
            $task->reports()->create($data + ['employee_id' => $employee->id]);
        }

        return back()->with('success', 'Report submitted.');
    }
}
