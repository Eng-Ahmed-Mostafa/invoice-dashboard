<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * Dates stay inside the last five months so the demo data reads like a
     * running ledger instead of random decades, and the due date always falls
     * after the issue date.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $invoiceDate = $this->faker->dateTimeBetween('-5 months', '-3 days');
        $dueDate = (clone $invoiceDate)->modify('+' . $this->faker->numberBetween(14, 45) . ' days');

        return [
            'invoice_number' => (int) ($invoiceDate->format('Y') . str_pad((string) $this->faker->unique()->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT)),
            'invoice_date' => $invoiceDate->format('Y-m-d'),
            'due_date' => $dueDate->format('Y-m-d'),
            'client_id' => \App\Models\Client::factory(),
            'total_amount' => $this->faker->randomFloat(2, 100, 10000),
        ];
    }
}
