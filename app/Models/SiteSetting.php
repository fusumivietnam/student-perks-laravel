<?php

namespace App\Models;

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
    ];

    public static function current(): self
    {
        return app('site.settings');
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
