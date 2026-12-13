<?php

namespace Database\Factories;

use App\Enums\EmployeeType;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'full_name' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'job_title' => fake()->jobTitle(),
            'type' => fake()->randomElement([
                EmployeeType::Supervisor,
                EmployeeType::FieldWorker,
            ]),
        ];
    }
}
