<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Member;
use App\Models\Ranting;
use App\Support\UraianAudit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UraianAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_tanggal_dan_nomor_rujukan_ditulis_sebagai_kata(): void
    {
        $ranting = Ranting::factory()->create(['nama' => 'Ranting Uji']);
        $log = new AuditLog;
        $log->subject_type = Member::class;
        $log->before = ['ranting_id' => 999999, 'tanggal_lahir' => null];
        $log->after = ['ranting_id' => $ranting->id, 'tanggal_lahir' => '2026-12-24T16:00:00.000000Z'];

        $this->assertSame([
            ['kolom' => 'Ranting', 'sebelum' => 'nomor 999999, sudah dihapus', 'sesudah' => 'Ranting Uji'],
            ['kolom' => 'Tanggal lahir', 'sebelum' => 'kosong', 'sesudah' => '25 Desember 2026'],
        ], UraianAudit::rincian($log));
    }
}
