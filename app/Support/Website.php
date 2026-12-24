<?php

namespace App\Support;

use App\Models\Tenant;

/**
 * The center's public website settings, stored in tenants.settings['website'].
 * The site is off until the center turns it on (إعدادات الموقع), so no tenant's
 * courses are public by accident.
 */
class Website
{
    public const FIELDS = [
        'enabled' => false,
        'site_url' => '',     // the address where the center shows its site (e.g. its own domain)
        'whatsapp' => '',
        'hero_badge' => 'التسجيل مفتوح الآن',
        'hero_title' => '',
        'hero_text' => '',
        'logo_url' => '',
        'address' => '',
        'hours' => '',
        'map_url' => '',
        'facebook' => '',
        'instagram' => '',
    ];

    public static function get(Tenant $tenant): array
    {
        $saved = (array) $tenant->setting('website', []);

        return array_merge(self::FIELDS, array_intersect_key($saved, self::FIELDS));
    }

    public static function save(Tenant $tenant, array $values): void
    {
        $settings = (array) $tenant->settings;
        $settings['website'] = array_merge(self::get($tenant), array_intersect_key($values, self::FIELDS));
        $tenant->settings = $settings;
        $tenant->save();
    }

    public static function enabled(Tenant $tenant): bool
    {
        return (bool) self::get($tenant)['enabled'];
    }

    /** The public page of a tenant's site on this app. */
    public static function publicUrl(Tenant $tenant): string
    {
        return url('/site/'.$tenant->slug);
    }

    /**
     * Which center an outside site (e.g. dentalhubmaroc.com/centre.jad) belongs to: the enabled
     * center whose "site address" matches it, or — while only one center has a site — that one.
     */
    public static function resolveFromUrl(string $from): ?Tenant
    {
        $norm = fn (string $u) => rtrim(preg_replace('#^https?://(www\.)?#i', '', strtolower(trim($u))), '/');
        $from = $norm($from);
        $enabled = Tenant::query()->get()->filter(fn (Tenant $t) => self::enabled($t))->values();

        if ($from !== '') {
            $match = $enabled->first(fn (Tenant $t) => ($u = $norm((string) self::get($t)['site_url'])) !== '' && ($from === $u || str_starts_with($from, $u.'/')));
            if ($match) {
                return $match;
            }
        }

        return $enabled->count() === 1 ? $enabled->first() : null;
    }

    public static function formSignature(Tenant $tenant, int $ts): string
    {
        return hash_hmac('sha256', 'site-form|'.$tenant->id.'|'.$ts, (string) config('app.key'));
    }
}
