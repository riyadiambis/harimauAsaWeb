<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvoiceItem>
 */
class InvoiceItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'tipe' => 'iuran',
            'deskripsi' => 'Iuran kas bulanan',
            'nominal' => 5000,
            'urutan_denda' => null,
            'dihapuskan' => false,
        ];
    }

    /** Fitur 04. Dipakai di sini hanya untuk menguji unique index-nya. */
    public function denda(int $urutan): static
    {
        return $this->state(fn (array $attributes) => [
            'tipe' => 'denda',
            'deskripsi' => "Denda keterlambatan ke-{$urutan}",
            'nominal' => 1000,
            'urutan_denda' => $urutan,
        ]);
    }
}
