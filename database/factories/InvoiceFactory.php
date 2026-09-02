<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\Period;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * nominal_tagihan sengaja tidak ada di sini: C-10 melarang mengisinya langsung,
 * dan mutatornya melempar. Nilainya muncul dari invoice_items.
 *
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'tipe' => 'kas',
            'period_id' => Period::factory(),
            'status' => 'pending',
        ];
    }

    /** Fitur 08: tagihan kumpulan tidak terikat periode kas. */
    public function kumpulan(): static
    {
        return $this->state(fn (array $attributes) => [
            'tipe' => 'kumpulan',
            'period_id' => null,
        ]);
    }
}
