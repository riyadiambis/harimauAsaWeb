<?php

namespace Database\Factories;

use App\Models\Period;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Period>
 */
class PeriodFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $bulan = fake()->numberBetween(1, 12);
        $tahun = fake()->numberBetween(2026, 2030);
        $awal = Carbon::create($tahun, $bulan, 1);

        return [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'nominal_dasar' => 5000,
            'tanggal_buka' => $awal->copy()->day(1),
            'tanggal_tutup' => $awal->copy()->day(5),
            'status' => 'draft',
        ];
    }

    /** C-11: tagihannya sudah diterbitkan. */
    public function aktif(): static
    {
        return $this->state(fn (array $attributes) => ['status' => 'aktif']);
    }

    public function bulan(int $bulan, int $tahun): static
    {
        $awal = Carbon::create($tahun, $bulan, 1);

        return $this->state(fn (array $attributes) => [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'tanggal_buka' => $awal->copy()->day(1),
            'tanggal_tutup' => $awal->copy()->day(5),
        ]);
    }
}
