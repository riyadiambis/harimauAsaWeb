<?php

namespace Tests\Feature\Panel;

use App\Filament\Resources\Anggota\Pages\ListAnggota;
use App\Models\AuditLog;
use App\Models\Member;
use App\Models\Ranting;
use App\Models\User;
use Filament\Tables\Columns\SelectColumn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/** BR-41. */
class DropdownAnggotaTest extends TestCase
{
    use RefreshDatabase;

    private function sebagai(string $bendera): Testable
    {
        $user = User::factory()->create();
        $user->{$bendera} = true;
        $user->save();
        $this->actingAs($user->fresh());

        return Livewire::test(ListAnggota::class);
    }

    private function ubah(Testable $tabel, string $kolom, Member $m, mixed $nilai): void
    {
        $tabel->call('updateTableColumnState', $kolom, (string) $m->getKey(), $nilai);
    }

    #[TestWith(['is_guru_besar'])]
    #[TestWith(['is_sekben'])]
    public function test_guru_besar_dan_sekben_mengubah_langsung_di_baris(string $bendera): void
    {
        $m = Member::factory()->create(['status' => 'aktif', 'tingkat_keanggotaan' => 'anggota']);
        $ranting = Ranting::factory()->create();
        $tabel = $this->sebagai($bendera);

        $this->ubah($tabel, 'tingkat_keanggotaan', $m, 'warga');
        $this->ubah($tabel, 'ranting_id', $m, (string) $ranting->id);
        $this->ubah($tabel, 'status', $m, 'alumni');

        $m->refresh();
        $this->assertSame(['warga', 'alumni', $ranting->id], [$m->tingkat_keanggotaan, $m->status, $m->ranting_id]);
        $this->assertNotNull($m->tanggal_naik_warga);
        $this->assertGreaterThanOrEqual(3, AuditLog::where('subject_id', $m->id)->where('subject_type', $m->getMorphClass())->count());

        $this->ubah($tabel, 'ranting_id', $m, '');
        $this->assertNull($m->fresh()->ranting_id);
    }

    #[TestWith(['is_admin'])]
    #[TestWith(['is_editor'])]
    public function test_admin_dan_editor_tetap_hanya_membaca(string $bendera): void
    {
        $m = Member::factory()->create(['status' => 'aktif', 'tingkat_keanggotaan' => 'anggota']);
        $tabel = $this->sebagai($bendera);

        $this->assertNotInstanceOf(SelectColumn::class, $tabel->instance()->getTable()->getColumn('status'));
        foreach (['tingkat_keanggotaan' => 'warga', 'status' => 'alumni', 'ranting_id' => Ranting::factory()->create()->id] as $kolom => $nilai) {
            try {
                $this->ubah($tabel, $kolom, $m, $nilai);
            } catch (\Throwable) {
                // Ditolak dengan galat juga boleh, asal datanya tetap.
            }
        }

        $m->refresh();
        $this->assertSame(['anggota', 'aktif', null], [$m->tingkat_keanggotaan, $m->status, $m->ranting_id]);
    }

    public function test_pendaftar_disetujui_lewat_dropdown_dan_tidak_bisa_kembali_menunggu(): void
    {
        $m = Member::factory()->create(['status' => 'pending', 'nia' => null]);
        $tabel = $this->sebagai('is_sekben');

        $this->ubah($tabel, 'status', $m, 'alumni');
        $this->assertSame('pending', $m->fresh()->status);

        $this->ubah($tabel, 'status', $m, 'aktif');
        $this->assertNotNull($m->fresh()->nia);

        foreach (['pending', 'ditolak', ''] as $nilai) {
            $this->ubah($tabel, 'status', $m, $nilai);
            $this->assertSame('aktif', $m->fresh()->status);
        }
    }

    public function test_status_admin_dan_yang_ditolak_terkunci(): void
    {
        $admin = User::factory()->create();
        $admin->is_admin = true;
        $admin->save();
        $a = Member::factory()->create(['user_id' => $admin->id, 'status' => 'aktif']);
        $d = Member::factory()->create(['status' => 'ditolak', 'nia' => null]);
        $tabel = $this->sebagai('is_guru_besar');

        $this->ubah($tabel, 'status', $a, 'non_aktif');
        $this->ubah($tabel, 'status', $d, 'aktif');

        $this->assertSame('aktif', $a->fresh()->status);
        $this->assertSame('ditolak', $d->fresh()->status);
    }

    public function test_nama_beraneh_tidak_merusak_halamannya_dan_ranting_bisa_dicari(): void
    {
        $user = User::factory()->create(['nama' => 'Uji "\'><script>alert(1)</script>']);
        $r = Ranting::factory()->create(['nama' => 'Ranting Dicari']);
        $m = Member::factory()->create(['user_id' => $user->id, 'status' => 'aktif', 'ranting_id' => $r->id]);
        $lain = Member::factory()->create(['status' => 'aktif']);

        $this->sebagai('is_sekben')
            ->assertDontSeeHtml('<script>alert(1)</script>')
            ->searchTable('Ranting Dicari')->assertCanSeeTableRecords([$m])->assertCanNotSeeTableRecords([$lain])
            ->searchTable('')->sortTable('ranting_id')->assertCanSeeTableRecords([$m, $lain]);
    }
}
