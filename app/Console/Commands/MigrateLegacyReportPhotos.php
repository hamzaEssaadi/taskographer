<?php

namespace App\Console\Commands;

use App\Models\TaskReport;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class MigrateLegacyReportPhotos extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reports:migrate-legacy-photos';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import report photos stored in the legacy "photos" column into the media library';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $migrated = 0;

        TaskReport::whereNotNull('photos')->each(function (TaskReport $report) use (&$migrated) {
            foreach ($report->photos ?? [] as $path) {
                $fullPath = Storage::disk('public')->path($path);

                if (! is_file($fullPath)) {
                    continue;
                }

                $report->addMedia($fullPath)
                    ->preservingOriginal()
                    ->toMediaCollection('photos');

                Storage::disk('public')->delete($path);
                $migrated++;
            }

            $report->photos = null;
            $report->save();
        });

        $this->info("Migrated {$migrated} photo(s) into the media library.");

        return self::SUCCESS;
    }
}
