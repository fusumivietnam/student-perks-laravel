<?php

namespace App\Models;

use App\Support\PublicCmsImage;
use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    public $incrementing = false;

    protected $fillable = [
        'id',
        'site_name',
        'short_name',
        'hero_eyebrow',
        'hero_title',
        'hero_description',
        'hero_cta',
        'seo_title',
        'seo_description',
        'footer_description',
        'indexing_enabled',
        'block_ai_training',
        'google_verification',
        'bing_verification',
        'logo_path',
        'favicon_path',
        'og_image_path',
    ];

    protected function casts(): array
    {
        return [
            'indexing_enabled' => 'boolean',
            'block_ai_training' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return app('site.settings');
    }

    public function brandingImageUrl(string $attribute): ?string
    {
        if (! in_array($attribute, ['logo_path', 'favicon_path', 'og_image_path'], true)) {
            return null;
        }

        return PublicCmsImage::url($this->{$attribute}, 'branding');
    }

    public static function defaults(): array
    {
        return [
            'site_name' => config('app.name'),
            ...config('site'),
            'footer_description' => config('app.name').' is an independent information directory. Providers determine eligibility, availability and redemption. Always verify terms on the provider website.',
        ];
    }
}
