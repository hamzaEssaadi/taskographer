<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\Task;
use App\Models\TaskReport;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * @extends Factory<TaskReport>
 */
class TaskReportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'task_id' => Task::factory(),
            'employee_id' => Employee::factory(),
            'description' => fake()->paragraph(),
            'photos' => null,
        ];
    }

    /**
     * Attach fake photos to the report.
     */
    public function withPhotos(int $count = 1): static
    {
        return $this->state(function () use ($count) {
            Storage::fake('public');

            $photos = [];

            for ($i = 0; $i < $count; $i++) {
                $photos[] = UploadedFile::fake()->image("photo-{$i}.jpg")
                    ->store('reports', 'public');
            }

            return ['photos' => $photos];
        });
    }
}
