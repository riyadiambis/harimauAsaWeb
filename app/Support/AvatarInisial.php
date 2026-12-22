<?php

namespace App\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Foto profil berupa inisial, dibuat di server sendiri.
 *
 * Bawaan Filament memintanya ke ui-avatars.com, yang berarti inisial setiap
 * pengurus dikirim ke pihak luar dan gambarnya rusak saat internet mati.
 */
class AvatarInisial implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        $inisial = str(Filament::getNameForDefaultAvatar($record))
            ->trim()
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn (string $kata): string => mb_strtoupper(mb_substr($kata, 0, 1)))
            ->join('');

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="#12214f"/>'
            .'<text x="32" y="33" fill="#ffffff" font-family="sans-serif" font-size="26" font-weight="700" text-anchor="middle" dominant-baseline="central">'
            .e($inisial).'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
