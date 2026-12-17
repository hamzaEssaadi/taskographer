<?php

namespace App\Console\Commands;

use App\Models\Task;
use Illuminate\Console\Command;

class GenerateRecurringTasks extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tasks:generate-recurring';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate upcoming instances for recurring tasks';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $count = 0;

        Task::query()
            ->whereNull('parent_task_id')
            ->where('recurrence', '!=', 'none')
            ->chunkById(100, function ($tasks) use (&$count) {
                foreach ($tasks as $task) {
                    $before = $task->instances()->count();
                    $task->generateUpcomingInstances();
                    $count += $task->instances()->count() - $before;
                }
            });

        $this->info("Generated {$count} recurring task instances.");

        return self::SUCCESS;
    }
}
