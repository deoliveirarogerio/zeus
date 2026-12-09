<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => ProductCategory::factory(),
            'name' => ucfirst(fake()->unique()->words(3, true)),
            'sku' => strtoupper(fake()->unique()->bothify('ZC-####')),
            'summary' => fake()->sentence(12),
            'description' => '<p>'.fake()->paragraph().'</p>',
            'featured' => false,
            'active' => true,
            'position' => 0,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['active' => false]);
    }

    public function featured(): static
    {
        return $this->state(['featured' => true]);
    }
}
