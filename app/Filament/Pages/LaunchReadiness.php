<?php

namespace App\Filament\Pages;

use App\Support\LaunchReadiness as ReadinessAudit;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class LaunchReadiness extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Configuration';

    protected static ?int $navigationSort = 20;

    protected string $view = 'filament.pages.launch-readiness';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    protected function getViewData(): array
    {
        abort_unless(static::canAccess(), 403);

        return ['report' => app(ReadinessAudit::class)->inspect()];
    }
}
