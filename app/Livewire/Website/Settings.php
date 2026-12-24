<?php

namespace App\Livewire\Website;

use App\Support\Website;
use Livewire\Component;

/** إعدادات الموقع: turn the public site on, its WhatsApp number, texts, address and links. */
class Settings extends Component
{
    public bool $enabled = false;

    public string $site_url = '';

    public string $whatsapp = '';

    public string $hero_badge = '';

    public string $hero_title = '';

    public string $hero_text = '';

    public string $logo_url = '';

    public string $address = '';

    public string $hours = '';

    public string $map_url = '';

    public string $facebook = '';

    public string $instagram = '';

    public function mount(): void
    {
        foreach (Website::get(auth()->user()->tenant) as $k => $v) {
            $this->{$k} = is_bool($this->{$k}) ? (bool) $v : (string) $v;
        }
    }

    protected function rules(): array
    {
        $url = ['nullable', 'url:https,http', 'max:500'];

        return [
            'enabled' => ['boolean'],
            'site_url' => $url,
            'whatsapp' => ['nullable', 'string', 'max:30', 'regex:/^[\d\s+()-]*$/'],
            'hero_badge' => ['nullable', 'string', 'max:120'],
            'hero_title' => ['nullable', 'string', 'max:160'],
            'hero_text' => ['nullable', 'string', 'max:500'],
            'logo_url' => $url,
            'address' => ['nullable', 'string', 'max:255'],
            'hours' => ['nullable', 'string', 'max:255'],
            'map_url' => $url,
            'facebook' => $url,
            'instagram' => $url,
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'site_url' => __('عنوان موقعك'),
            'whatsapp' => __('رقم واتساب'),
            'logo_url' => __('رابط الشعار'),
            'map_url' => __('رابط Google Maps'),
            'facebook' => __('رابط فيسبوك'),
            'instagram' => __('رابط إنستغرام'),
        ];
    }

    public function save(): void
    {
        $data = $this->validate();
        $data = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $data);
        Website::save(auth()->user()->tenant, $data);
        $this->dispatch('toast', message: __('تم حفظ إعدادات الموقع'));
    }

    public function render()
    {
        return view('livewire.website.settings', [
            'publicUrl' => Website::publicUrl(auth()->user()->tenant),
        ])->extends('layouts.app')->section('content')->title(__('إعدادات الموقع'));
    }
}
