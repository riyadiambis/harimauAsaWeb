<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'metode' => 'transfer',
            'nominal_diharapkan' => 5000,
            'status' => 'menunggu',
        ];
    }

    public function disetujui(int $diterima = 5000): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'disetujui',
            'nominal_diterima' => $diterima,
            'diperiksa_at' => now(),
        ]);
    }
}
