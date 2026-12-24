<?php

namespace App\Filament\Concerns;

use App\Support\MenuPanel;

/** BR-58: hanya tab pertama yang boleh dibuka orangnya yang tampil di menu kiri. */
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
}
