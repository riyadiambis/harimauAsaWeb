<?php

namespace App\Filament\Resources\Anggota\Schemas;

use App\Models\Member;
use App\Support\Pengesahan;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;

/**
 * Rincian anggota, baca saja. Tidak ada satu pun entri yang bisa disunting di
 * sini — penyuntingan dikerjakan sesi berikutnya dengan policy dan audit
 * lognya masing-masing.
 */
class AnggotaInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identitas')
                ->columns(2)
                ->schema([
                    TextEntry::make('user.nama')
                        ->label('Nama lengkap'),

                    // A-11 melarang username di halaman PUBLIK; panel bukan
                    // halaman publik. A-7 menyampaikan sandi sementara lewat
                    // WhatsApp, dan sandi tanpa username tidak bisa dipakai
                    // masuk. Sengaja hanya di rincian, bukan kolom di daftar.
                    TextEntry::make('user.username')
                        ->label('Username')
                        ->fontFamily(FontFamily::Mono)
                        ->copyable()
                        ->copyMessage('Username disalin'),

                    TextEntry::make('user.no_hp')
                        ->label('Nomor WhatsApp')
                        ->copyable()
                        // Editor boleh membuka rincian (B-17), tapi tidak
                        // punya urusan menghubungi anggota.
                        ->visible(fn (Member $record): bool => auth()->user()?->can('ubahData', $record) ?? false)
                        ->placeholder('Belum diisi'),

                    TextEntry::make('persetujuan')
                        ->label('Yang menyetujui pendaftaran')
                        ->formatStateUsing(fn (string $state): string => Member::LABEL_PERSETUJUAN[$state] ?? $state)
                        ->placeholder('Belum dicatat'),

                    TextEntry::make('nia')
                        ->label('NIA')
                        ->fontFamily(FontFamily::Mono)
                        // B-1: null selama pendaftar masih pending.
                        ->placeholder('Belum terbit — pendaftaran belum disetujui'),

                    TextEntry::make('no_warga')
                        ->label('Nomor warga')
                        ->fontFamily(FontFamily::Mono)
                        // B-13: hanya untuk tingkat warga.
                        ->placeholder('Belum ada'),

                    TextEntry::make('status')
                        ->label('Status keanggotaan')
                        ->badge()
                        ->formatStateUsing(fn (string $state): string => Member::LABEL_STATUS[$state] ?? $state)
                        ->color(fn (string $state): string => match ($state) {
                            'aktif' => 'success',
                            'pending' => 'warning',
                            'non_aktif' => 'danger',
                            default => 'gray',
                        }),
                ]),

            Section::make('Tingkat & sabuk')
                ->columns(2)
                ->schema([
                    TextEntry::make('tingkat_keanggotaan')
                        ->label('Tingkat keanggotaan')
                        ->badge()
                        ->formatStateUsing(fn (string $state): string => Member::LABEL_TINGKAT_KEANGGOTAAN[$state] ?? $state)
                        ->color(fn (string $state): string => $state === 'warga' ? 'warning' : 'gray')
                        ->helperText('Penentu kewajiban kas bulanan.'),

                    TextEntry::make('tingkatan')
                        ->label('Tingkatan sabuk')
                        ->formatStateUsing(fn (string $state): string => Member::LABEL_TINGKATAN[$state] ?? $state),

                    TextEntry::make('ranting.nama')
                        ->label('Ranting')
                        ->placeholder('Belum ditentukan'),

                    // B-21: wilayah tidak pernah diisi terpisah. Ia dibaca
                    // lewat rantingnya, jadi tidak bisa kosong sendiri.
                    TextEntry::make('ranting.wilayah.nama')
                        ->label('Cabang')
                        ->placeholder('Mengikuti ranting'),
                ]),

            Section::make('Tanggal')
                ->columns(2)
                ->schema([
                    TextEntry::make('tanggal_gabung')
                        ->label('Tanggal gabung')
                        ->date('j F Y'),

                    TextEntry::make('tanggal_naik_warga')
                        ->label('Tanggal naik warga')
                        // B-7: terisi hanya setelah naik ke tingkat warga.
                        ->date('j F Y')
                        ->placeholder('Belum naik warga'),

                    TextEntry::make('diterima_oleh')
                        ->label('Diterima oleh')
                        ->getStateUsing(fn (Member $record): ?string => $record->diterima_oleh === null ? null : implode(', ', array_filter([$record->diterima_oleh, $record->diterima_sebagai, $record->diterima_pada?->translatedFormat('j F Y')])))
                        ->placeholder('Tidak tercatat'),

                    TextEntry::make('disahkan_oleh')
                        ->label('Pengesahan kartu')
                        ->getStateUsing(fn (Member $record): ?string => Pengesahan::sah($record) ? "{$record->disahkan_oleh}, {$record->disahkan_pada->translatedFormat('j F Y')}" : null)
                        ->placeholder('Menunggu Guru Besar')
                        ->visible(fn (Member $record): bool => $record->berkartuWarga()),
                ]),
        ]);
    }
}
