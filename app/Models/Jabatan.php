<?php

namespace App\Models;

use App\Exceptions\PucukException;
use App\Exceptions\SiklusAtasanException;
use App\Models\Concerns\MencatatAudit;
use App\Support\Hak;
use App\Support\HakJabatan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

// B-3: nama_jabatan teks bebas — tidak ada enum, tidak ada daftar tetap, dan
// tidak divalidasi terhadap apa pun.
#[Table('jabatan')]
#[Fillable(['periode_id', 'user_id', 'nama_pemegang', 'nama_jabatan', 'parent_id', 'ranting_id', 'wilayah_id', 'urutan', 'hak', 'boleh_beri', 'pendamping', 'serah_user_id', 'serah_sampai', 'pucuk', 'diangkat_pada'])]
class Jabatan extends Model
{
    use HasFactory, MencatatAudit;

    /** Diisi pohon(): nama jabatan pusat yang dirangkap pemegangnya. */
    public ?string $merangkap = null;

    /** Dinyalakan App\Support\Pucuk sesudah semua pihak setuju. */
    public bool $lewatPersetujuan = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['hak' => 'array', 'boleh_beri' => 'array', 'pendamping' => 'boolean', 'serah_sampai' => 'date', 'diangkat_pada' => 'date'];
    }

    /**
     * B-4 mencakup "mengisi/mengubah", jadi pembuatan dan penghapusan baris
     * ikut dicatat — bukan hanya perubahan kolom.
     *
     * @return array<int, string>
     */
    public function kolomDiaudit(): array
    {
        return ['periode_id', 'user_id', 'nama_pemegang', 'nama_jabatan', 'parent_id', 'ranting_id', 'wilayah_id', 'urutan', 'hak', 'boleh_beri', 'pendamping', 'serah_user_id', 'serah_sampai', 'pucuk'];
    }

    /**
     * @return array<int, string>
     */
    public function peristiwaDiaudit(): array
    {
        return ['created', 'updated', 'deleted'];
    }

    /**
     * B-19: rantai atasan tidak boleh melingkar.
     *
     * Ditelusuri sampai akar, bukan sekadar membandingkan dengan diri sendiri —
     * A→B→A juga melingkar. Dipasang di model supaya panel, tinker, dan seeder
     * sama-sama terjaga; bagan /struktur menelusuri parent secara rekursif dan
     * akan berputar tanpa ujung kalau satu lingkaran lolos.
     */
    protected static function booted(): void
    {
        static::saved(fn () => HakJabatan::sinkronkan());
        static::deleted(fn () => HakJabatan::sinkronkan());

        // BR-55: apa pun jalurnya, pemegang pucuk hanya berganti lewat Pucuk.
        static::saving(function (self $jabatan): void {
            if ($jabatan->exists && ! $jabatan->lewatPersetujuan && $jabatan->getOriginal('pucuk') !== null && $jabatan->isDirty(['user_id', 'nama_pemegang', 'pucuk', 'periode_id'])) {
                throw PucukException::harusDisetujui($jabatan->nama_jabatan);
            }
        });

        static::deleting(function (self $jabatan): void {
            if ($jabatan->pucuk !== null) {
                throw PucukException::tidakBisaDihapus($jabatan->nama_jabatan);
            }
        });

        static::saving(function (self $jabatan): void {
            if ($jabatan->parent_id === null || ! $jabatan->isDirty('parent_id')) {
                return;
            }

            if ($jabatan->parent_id === $jabatan->getKey()) {
                throw SiklusAtasanException::dirinyaSendiri($jabatan->nama_jabatan);
            }

            $calon = static::find($jabatan->parent_id);

            if ($calon === null || $jabatan->getKey() === null) {
                return;
            }

            foreach ($calon->rantaiAtasan() as $atasan) {
                if ($atasan->getKey() === $jabatan->getKey()) {
                    throw SiklusAtasanException::sudahDiRantaiAtasan(
                        $jabatan->nama_jabatan,
                        $calon->nama_jabatan,
                    );
                }
            }
        });
    }

    /**
     * Pergantian orang dan haknya jadi satu: kalau salah satunya gagal, batal
     * semua.
     *
     * @param  array<string, mixed>  $options
     */
    public function save(array $options = []): bool
    {
        return DB::transaction(fn (): bool => parent::save($options));
    }

    /**
     * Hak yang benar-benar berlaku. Jabatan pucuk selalu semua hak (BR-55),
     * tidak dari centang.
     *
     * @return list<string>
     */
    public function hakBerlaku(): array
    {
        return $this->pucuk === null ? ($this->hak ?? []) : array_keys(Hak::RINCI);
    }

    /** Isinya yang tersimpan, tanpa perubahan yang belum disimpan. */
    public function tersimpan(): self
    {
        return (new self)->newFromBuilder($this->getRawOriginal());
    }

    /**
     * Pemegangnya, dan pemegang lama selama serah terima belum berakhir.
     *
     * @return list<int>
     */
    public function idPemegangBerlaku(): array
    {
        return array_values(array_filter([$this->user_id, $this->sedangSerahTerima() ? $this->serah_user_id : null]));
    }

    public function sedangSerahTerima(): bool
    {
        return $this->serah_user_id !== null && $this->serah_sampai?->gte(today());
    }

    /**
     * Ranting yang diurus jabatan ini. Null berarti tidak dibatasi.
     *
     * @return list<int>|null
     */
    public function cakupan(): ?array
    {
        return match (true) {
            $this->ranting_id !== null => [$this->ranting_id],
            $this->wilayah_id !== null => Ranting::where('wilayah_id', $this->wilayah_id)->pluck('id')->all(),
            default => null,
        };
    }

    /**
     * Semua kotak di bawahnya.
     *
     * @return \Illuminate\Support\Collection<int, self>
     */
    public function keturunan(): \Illuminate\Support\Collection
    {
        $semua = static::where('periode_id', $this->periode_id)->get()->groupBy('parent_id');
        $hasil = collect();
        $antre = [$this->id];

        while ($antre !== [] && $hasil->count() < 1000) {
            foreach ($semua->get(array_shift($antre), []) as $anak) {
                $hasil->push($anak);
                $antre[] = $anak->id;
            }
        }

        return $hasil;
    }

    /**
     * Bagan satu masa kepengurusan. Semuanya diambil sekali lalu dirangkai di
     * memori, jadi kedalamannya tidak menambah query.
     *
     * @return Collection<int, self>
     */
    public static function pohon(int $periodeId): Collection
    {
        $semua = static::where('periode_id', $periodeId)
            ->with(['user:id,nama', 'ranting:id,nama'])
            ->orderByDesc('pendamping')->orderBy('urutan')->orderBy('id')
            ->get();

        // Wakil Ketua yang dirangkap pengurus lain tidak punya kotak sendiri.
        // Kotaknya muncul begitu dipegang orang yang khusus.
        foreach ($semua->where('pucuk', 'admin')->whereNotNull('user_id') as $wakil) {
            $utama = $semua->first(fn (self $j): bool => $j->user_id === $wakil->user_id && ! $j->is($wakil));

            if ($utama !== null && $semua->doesntContain('parent_id', $wakil->id)) {
                $utama->merangkap = $wakil->nama_jabatan;
                $semua = $semua->reject(fn (self $j): bool => $j->is($wakil))->values();
            }
        }

        $perAtasan = $semua->groupBy(fn (self $j): int => $j->parent_id ?? 0);

        $semua->each(fn (self $j) => $j->setRelation('children', $perAtasan->get($j->id, new Collection)));

        return $perAtasan->get(0, new Collection);
    }

    /**
     * Dirinya sendiri lalu seluruh atasannya sampai akar.
     *
     * Punya penjaga langkah supaya data yang sudah terlanjur melingkar — dari
     * sebelum B-19 ada, atau dari perubahan langsung di database — tidak membuat
     * ini menggantung.
     *
     * @return list<self>
     */
    public function rantaiAtasan(): array
    {
        $rantai = [];
        $simpul = $this;
        $langkah = 0;

        while ($simpul !== null && $langkah++ < 64) {
            $rantai[] = $simpul;
            $simpul = $simpul->parent_id === null ? null : static::find($simpul->parent_id);
        }

        return $rantai;
    }

    /**
     * Jabatan yang boleh dipilih sebagai atasan: satu periode, bukan dirinya
     * sendiri, dan bukan bawahannya (B-19).
     *
     * @return list<int>
     */
    public function idCalonAtasan(): array
    {
        $terlarang = [$this->getKey(), ...$this->idSeluruhBawahan()];

        return static::query()
            ->where('periode_id', $this->periode_id)
            ->whereNotIn('id', array_filter($terlarang))
            ->pluck('id')
            ->all();
    }

    /**
     * @return list<int>
     */
    private function idSeluruhBawahan(): array
    {
        $id = [];
        $antre = [$this->getKey()];
        $langkah = 0;

        while ($antre !== [] && $langkah++ < 64) {
            $anak = static::whereIn('parent_id', $antre)->pluck('id')->all();
            $anak = array_values(array_diff($anak, $id));

            if ($anak === []) {
                break;
            }

            $id = [...$id, ...$anak];
            $antre = $anak;
        }

        return $id;
    }

    /**
     * Nama yang tampil di bagan. Null berarti jabatannya belum ada orangnya.
     * Nama dari akun didahulukan supaya ikut berubah kalau akunnya diperbaiki.
     */
    public function pemegang(): ?string
    {
        return $this->user?->nama ?? $this->nama_pemegang;
    }

    /**
     * @return BelongsTo<PeriodeKepengurusan, $this>
     */
    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodeKepengurusan::class, 'periode_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Atasan di bagan.
     *
     * @return BelongsTo<Jabatan, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * Bawahan langsung di bagan.
     *
     * @return HasMany<Jabatan, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * @return BelongsTo<Ranting, $this>
     */
    public function ranting(): BelongsTo
    {
        return $this->belongsTo(Ranting::class);
    }
}
