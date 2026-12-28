<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Inertia\Inertia;
use Inertia\Response;

class AchievementController extends Controller
{
    /**
     * Display tasks that have submitted reports.
     */
    public function index(): Response
    {
        return Inertia::render('Achievements/Index', [
            'tasks' => Task::query()
                ->whereHas('reports')
                ->with([
                    'assignees' => fn ($query) => $query
                        ->select('id', 'full_name', 'job_title', 'type')
                        ->withPivot('status'),
                ])
                ->withCount('reports')
                ->latest()
                ->paginate(12),
        ]);
    }

    /**
     * Display a submitted task's details, reports, and locations.
     */
    public function show(Task $task): Response
    {
        return Inertia::render('Achievements/Show', [
            'task' => $task->load([
                'assignees:id,full_name,job_title,type',
                'reports' => fn ($query) => $query
                    ->with('employee:id,full_name,job_title')
                    ->latest(),
            ]),
        ]);
    }
}
