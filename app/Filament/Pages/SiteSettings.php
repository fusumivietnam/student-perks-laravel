<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class SiteSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected string $view = 'filament.pages.site-settings';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->form->fill(SiteSetting::current()->only(['site_name', 'short_name', 'hero_eyebrow', 'hero_title', 'hero_description', 'hero_cta', 'seo_title', 'seo_description', 'footer_description']));
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identity')
                    ->schema([
                        TextInput::make('site_name')->required()->maxLength(100),
                        TextInput::make('short_name')->required()->maxLength(8),
                    ]),
                Section::make('Homepage')
                    ->schema([
                        TextInput::make('hero_eyebrow')->required()->maxLength(120),
                        TextInput::make('hero_title')->required()->maxLength(160),
                        Textarea::make('hero_description')->required()->maxLength(500),
                        TextInput::make('hero_cta')->required()->maxLength(50),
                    ]),
                Section::make('Search appearance')
                    ->schema([
                        TextInput::make('seo_title')->required()->maxLength(160),
                        Textarea::make('seo_description')->required()->maxLength(320),
                    ]),
                Section::make('Footer')
                    ->schema([
                        Textarea::make('footer_description')->required()->maxLength(500),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        SiteSetting::updateOrCreate(['id' => 1], $this->form->getState());

        app()->forgetInstance('site.settings');

        Notification::make()->title('Settings saved')->success()->send();
    }
}
