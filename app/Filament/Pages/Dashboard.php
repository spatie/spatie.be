<?php

namespace App\Filament\Pages;

use App\Enums\AdminRole;

class Dashboard extends \Filament\Pages\Dashboard
{
    public static function canAccess(): bool
    {
        return auth()->user()?->adminPanelRole() === AdminRole::FullAccess;
    }

    public function getColumns(): int|array
    {
        return 3;
    }
}
