<div>
    <x-page-header :title="__('إعدادات الموقع')" :subtitle="__('موقع المركز العمومي: الدورات من «دورات الموقع»، والتسجيلات تصل إلى «طلبات التسجيل».')">
        <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="btn-secondary"><x-icon name="eye" class="w-4 h-4" /> {{ __('عرض الموقع') }}</a>
    </x-page-header>

    <form wire:submit="save" class="grid grid-cols-1 xl:grid-cols-3 gap-5">
        <div class="xl:col-span-2 space-y-5">
            <div class="card p-5 space-y-4">
                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" wire:model.live="enabled" class="mt-1 rounded border-ink-300 text-brand-600" />
                    <span>
                        <span class="block font-bold text-ink-900">{{ __('تفعيل موقع المركز') }}</span>
                        <span class="block text-sm text-ink-500">{{ __('عند التفعيل يظهر الموقع للزوار ويستقبل طلبات التسجيل.') }}</span>
                    </span>
                </label>
                <div class="rounded-xl bg-ink-50 p-3 text-sm">
                    <p class="text-ink-500 mb-1">{{ __('رابط موقعك على JadPro') }}</p>
                    <a href="{{ $publicUrl }}" target="_blank" rel="noopener" dir="ltr" class="font-semibold text-brand-700 break-all">{{ $publicUrl }}</a>
                </div>
                <div>
                    <label class="block text-sm font-medium text-ink-700 mb-1.5">{{ __('عنوان موقعك الخاص (اختياري)') }}</label>
                    <input type="url" wire:model="site_url" dir="ltr" class="input ps-3" placeholder="https://..." />
                    <p class="text-[11px] text-ink-400 mt-1">{{ __('إن كان للمركز موقع على نطاق آخر يعرض هذه الصفحة، اكتب عنوانه هنا ليتعرّف عليه JadPro.') }}</p>
                    @error('site_url') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="card p-5 space-y-4">
                <h3 class="font-bold text-ink-900">{{ __('واجهة الموقع') }}</h3>
                <div>
                    <label class="block text-sm font-medium text-ink-700 mb-1.5">{{ __('الشارة أعلى الواجهة') }}</label>
                    <input type="text" wire:model="hero_badge" class="input ps-3" placeholder="{{ __('التسجيل مفتوح الآن') }}" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-ink-700 mb-1.5">{{ __('العنوان الرئيسي') }}</label>
                    <input type="text" wire:model="hero_title" class="input ps-3" placeholder="{{ __('طوّر مهاراتك واصنع مستقبلك مع :name', ['name' => auth()->user()->tenant?->name]) }}" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-ink-700 mb-1.5">{{ __('النص تحت العنوان') }}</label>
                    <textarea wire:model="hero_text" rows="3" class="input ps-3 py-2"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-ink-700 mb-1.5">{{ __('رابط الشعار') }}</label>
                    <input type="url" wire:model="logo_url" dir="ltr" class="input ps-3" placeholder="https://..." />
                    @error('logo_url') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="space-y-5">
            <div class="card p-5 space-y-4">
                <h3 class="font-bold text-ink-900">{{ __('التواصل') }}</h3>
                <div>
                    <label class="block text-sm font-medium text-ink-700 mb-1.5">{{ __('رقم واتساب') }}</label>
                    <input type="text" wire:model="whatsapp" dir="ltr" class="input ps-3 ltr-nums" placeholder="212661202337" />
                    @error('whatsapp') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-ink-700 mb-1.5">{{ __('العنوان') }}</label>
                    <input type="text" wire:model="address" class="input ps-3" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-ink-700 mb-1.5">{{ __('أوقات العمل') }}</label>
                    <input type="text" wire:model="hours" class="input ps-3" />
                </div>
                @foreach (['map_url' => __('رابط Google Maps'), 'facebook' => __('رابط فيسبوك'), 'instagram' => __('رابط إنستغرام')] as $field => $label)
                    <div>
                        <label class="block text-sm font-medium text-ink-700 mb-1.5">{{ $label }}</label>
                        <input type="url" wire:model="{{ $field }}" dir="ltr" class="input ps-3" placeholder="https://..." />
                        @error($field) <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>
            <button type="submit" class="btn-primary w-full justify-center" wire:loading.attr="disabled" wire:target="save">
                <x-icon name="check" class="w-4 h-4" /> {{ __('حفظ') }}
            </button>
        </div>
    </form>
</div>
