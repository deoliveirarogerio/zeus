<?php

namespace Database\Factories;

use App\Models\QuoteRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuoteRequest>
 */
class QuoteRequestFactory extends Factory
{
    private static int $sequence = 0;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'company' => fake()->company(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '11994755415',
            'city' => 'São Paulo',
            'state' => 'SP',
            'message' => fake()->sentence(),
            'status' => 'new',
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (QuoteRequest $quote) {
            $quote->forceFill([
                'protocol' => $quote->protocol ?? sprintf('ORC-%d-%06d', now()->year, ++self::$sequence + 900000),
                'consent_at' => $quote->consent_at ?? now(),
                'consent_ip' => '127.0.0.1',
                'consent_text' => QuoteRequest::CONSENT_TEXT,
            ]);
        });
    }
}
