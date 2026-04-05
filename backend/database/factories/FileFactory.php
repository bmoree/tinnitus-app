<?php

namespace Database\Factories;

use App\Models\File;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<File>
 */
class FileFactory extends Factory
{
    public function definition(): array
    {
        $mimes = ['image/jpeg', 'image/png', 'application/pdf'];
        $mime = fake()->randomElement($mimes);
        $ext = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'application/pdf' => 'pdf',
        };

        return [
            'user_id' => User::factory(),
            'disk' => 'do-spaces',
            'path' => fake()->uuid().'/'.(string) fake()->uuid().'.'.$ext,
            'filename' => fake()->word().'.'.$ext,
            'mime_type' => $mime,
            'size' => fake()->numberBetween(1024, 10485760),
            'metadata' => null,
        ];
    }
}
