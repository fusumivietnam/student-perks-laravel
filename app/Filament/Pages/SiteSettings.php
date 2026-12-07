<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use App\Support\PublicCmsImage;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class SiteSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Configuration';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.pages.site-settings';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->form->fill(SiteSetting::current()->only(['site_name', 'short_name', 'hero_eyebrow', 'hero_title', 'hero_description', 'hero_cta', 'seo_title', 'seo_description', 'footer_description', 'indexing_enabled', 'block_ai_training', 'google_verification', 'bing_verification', 'logo_path', 'favicon_path', 'og_image_path']));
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
                Section::make('Branding media')
                    ->description('Optional JPEG, PNG or WebP images, up to 4 MB each. Missing images use the built-in fallback.')
                    ->schema([
                        $this->brandingUpload('logo_path', 'Website logo'),
                        $this->brandingUpload('favicon_path', 'Favicon'),
                        $this->brandingUpload('og_image_path', 'Default social sharing image'),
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
                Section::make('Crawlers and indexing')
                    ->schema([
                        Toggle::make('indexing_enabled')
                            ->label('Allow public search indexing')
                            ->helperText('Disable before launch. Public pages remain accessible with noindex; private content remains protected.'),
                        Toggle::make('block_ai_training')
                            ->label('Request AI training crawler opt-out')
                            ->helperText('Applies to selected named crawlers that respect robots.txt, not an access control.'),
                    ]),
                Section::make('Webmaster verification')
                    ->schema([
                        TextInput::make('google_verification')
                            ->label('Google Search Console token')
                            ->maxLength(255)
                            ->rule('regex:/\A[A-Za-z0-9_-]+\z/D'),
                        TextInput::make('bing_verification')
                            ->label('Bing Webmaster token')
                            ->maxLength(255)
                            ->rule('regex:/\A[A-Za-z0-9_-]+\z/D'),
                    ]),
                Section::make('Footer')
                    ->schema([
                        Textarea::make('footer_description')->required()->maxLength(500),
                    ]),
            ])
            ->statePath('data');
    }

    private function brandingUpload(string $attribute, string $label): FileUpload
    {
        return FileUpload::make($attribute)
            ->label($label)
            ->preventFilePathTampering()
            ->image()
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->maxSize(4096)
            ->imagePreviewHeight('120')
            ->disk('public')
            ->directory('branding');
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $data = $this->form->getState();

        foreach (['logo_path', 'favicon_path', 'og_image_path'] as $attribute) {
            if (filled($data[$attribute] ?? null) && ! PublicCmsImage::url($data[$attribute], 'branding')) {
                throw ValidationException::withMessages([
                    'data.'.$attribute => 'Select a valid branding image.',
                ]);
            }
        }

        SiteSetting::updateOrCreate(['id' => 1], $data);

        app()->forgetInstance('site.settings');

        Notification::make()->title('Settings saved')->success()->send();
    }
}
