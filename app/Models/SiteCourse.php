<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A course shown on the center's public website (دورات الموقع). */
class SiteCourse extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'tenant_id', 'course_id', 'title', 'badge', 'description', 'image',
        'packages', 'duration', 'sort_order', 'is_published',
    ];

    protected function casts(): array
    {
        return [
            'packages' => 'array',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function registrations()
    {
        return $this->hasMany(SiteRegistration::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /** @return list<array{name: string, price: string}> */
    public function packageList(): array
    {
        return array_values(array_filter(array_map(fn ($p) => [
            'name' => trim((string) ($p['name'] ?? '')),
            'price' => trim((string) ($p['price'] ?? '')),
        ], (array) $this->packages), fn ($p) => $p['name'] !== ''));
    }

    /** "Name | price" per line, as the admin form edits it. */
    public function packagesText(): string
    {
        return implode("\n", array_map(fn ($p) => $p['name'].($p['price'] !== '' ? ' | '.$p['price'] : ''), $this->packageList()));
    }

    /** @return list<array{name: string, price: string}> */
    public static function parsePackages(string $text): array
    {
        $out = [];
        foreach (preg_split('/\r?\n/', $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            [$name, $price] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '');
            $out[] = ['name' => mb_substr($name, 0, 120), 'price' => mb_substr($price, 0, 60)];
        }

        return array_slice($out, 0, 12);
    }

    public function imageUrl(): ?string
    {
        if (! $this->image) {
            return null;
        }

        return preg_match('#^https?://#i', $this->image) ? $this->image : asset($this->image);
    }

    /** The text a visitor picks as "package" in the sign-up form. */
    public static function packageLabel(array $p): string
    {
        return $p['name'].($p['price'] !== '' ? ' — '.$p['price'] : '');
    }
}
