<?php

namespace Database\Factories;

use App\Enums\FileStatus;
use App\Models\File;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<File>
 */
class FileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->word().'.pdf';

        return [
            'user_id' => User::factory(),
            'name' => $name,
            'disk' => config('filesystems.default'),
            'path' => 'uploads/'.Str::uuid().'/'.$name,
            'mime_type' => 'application/pdf',
            'size' => fake()->numberBetween(1_000, 5_000_000),
            'status' => FileStatus::Uploaded,
            'uploaded_at' => now(),
        ];
    }

    /**
     * Indicate the upload URL was issued but the upload is not confirmed.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => FileStatus::Pending,
            'size' => 0,
            'uploaded_at' => null,
        ]);
    }
}
