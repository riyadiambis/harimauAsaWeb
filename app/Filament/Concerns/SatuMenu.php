<?php

namespace App\Filament\Concerns;

use App\Support\MenuPanel;
use Filament\Support\Icons\Heroicon;

/** BR-58: hanya halaman pertama yang boleh dibuka orangnya yang tampil di menu kiri. */
trait SatuMenu
{
    public static function shouldRegisterNavigation(): bool
    {
        return array_key_first(MenuPanel::kelompok(static::class)) === static::class;
    }

    /** @return list<string> */
    public static function getNavigationItemActiveRoutePattern(): array
    {
        return array_map(MenuPanel::pola(...), array_keys(MenuPanel::kelompok(static::class)));
    }

    public static function getNavigationLabel(): string
    {
        return MenuPanel::tulisan(static::class);
    }

    public static function getNavigationIcon(): Heroicon
    {
        return MenuPanel::ikon(static::class);
    }

    public static function getNavigationGroup(): ?string
    {
        return null;
    }

    public static function getNavigationSort(): int
    {
        return MenuPanel::urutan(static::class);
    }

    public static function getNavigationBadge(): ?string
    {
        return MenuPanel::jumlah(static::class);
    }
}
