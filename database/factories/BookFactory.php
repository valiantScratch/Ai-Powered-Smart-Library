<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Book>
 */
class BookFactory extends Factory
{
    /** Small, realistic pool of genres so demand-analytics/recommendation queries have something to group by. */
    private const GENRES = [
        'Computer Science', 'Mathematics', 'Physics', 'Literature', 'History',
        'Business', 'Philosophy', 'Biology', 'Engineering', 'Economics',
    ];

    public function definition(): array
    {
        return [
            'isbn' => fake()->unique()->isbn13(),
            'title' => ucwords(fake()->words(random_int(2, 5), true)),
            'author' => fake()->name(),
            'genre' => fake()->randomElement(self::GENRES),
            'publisher' => fake()->company(),
            'published_year' => fake()->numberBetween(1990, 2025),
            'description' => fake()->paragraph(),
            'market_price' => fake()->randomFloat(2, 200, 3000), // Tk
        ];
    }
}
