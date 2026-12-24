<div>
    <x-page-header :title="__('دورات الموقع')" :subtitle="__('الدورات التي تظهر في موقع المركز. ما تضيفه أو تعدّله هنا يظهر في الموقع مباشرة.')">
        <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="btn-secondary"><x-icon name="eye" class="w-4 h-4" /> {{ __('عرض الموقع') }}</a>
        @if ($centerCourses)
            <button type="button" class="btn-secondary" wire:click="importCenterCourses" wire:loading.attr="disabled">
                <x-icon name="download" class="w-4 h-4" /> {{ __('استيراد دورات المركز') }}
            </button>
        @endif
        <button type="button" class="btn-primary" wire:click="openCreate">
            <x-icon name="plus" class="w-4 h-4" /> {{ __('دورة جديدة') }}
        </button>
    </x-page-header>

    @unless ($enabled)
        <div class="card p-4 mb-5 flex flex-col sm:flex-row sm:items-center gap-3 border-amber-200 bg-amber-50">
            <x-icon name="triangle-alert" class="w-5 h-5 text-amber-600 shrink-0" />
            <p class="text-sm text-amber-800 flex-1">{{ __('الموقع غير مفعّل بعد، فلا يراه الزوار. فعّله من «إعدادات الموقع».') }}</p>
            @can('manage-settings')
                <a href="/website/settings" class="btn-secondary">{{ __('إعدادات الموقع') }}</a>
            @endcan
        </div>
    @endunless

    @if ($courses->isEmpty())
        <div class="card">
            <x-empty-state icon="globe" :title="__('لا توجد دورات في الموقع بعد')" :description="__('أضف دورة بباقاتها وأثمنتها، أو استورد دورات المركز دفعة واحدة.')" />
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @foreach ($courses as $c)
                <div class="card overflow-hidden flex flex-col {{ $c->is_published ? '' : 'opacity-60' }}" wire:key="sc-{{ $c->id }}">
                    <div class="relative h-36 bg-ink-100">
                        @if ($c->imageUrl())
                            <img src="{{ $c->imageUrl() }}" alt="" class="w-full h-full object-cover" onerror="this.remove()">
                        @endif
                        @if ($c->badge)
                            <span class="absolute top-2 start-2 rounded-full bg-white/90 px-2.5 py-1 text-[11px] font-semibold text-brand-700">{{ $c->badge }}</span>
                        @endif
                        <span class="absolute top-2 end-2 inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $c->is_published ? 'bg-emerald-500 text-white' : 'bg-ink-500 text-white' }}">
                            <x-icon name="eye" class="w-3 h-3" /> {{ $c->is_published ? __('ظاهرة') : __('مخفية') }}
                        </span>
                    </div>
                    <div class="p-5 flex flex-col flex-1">
                        <h3 class="font-bold text-ink-900 mb-2">{{ $c->title }}</h3>
                        @if ($c->packageList())
                            <ul class="text-sm divide-y divide-ink-100 mb-3">
                                @foreach ($c->packageList() as $p)
                                    <li class="flex justify-between gap-3 py-1.5"><span class="text-ink-600">{{ $p['name'] }}</span><span class="font-bold text-ink-900">{{ $p['price'] }}</span></li>
                                @endforeach
                            </ul>
                        @endif
                        <a href="/website/registrations?course={{ $c->id }}" class="mt-auto mb-3 flex items-center justify-between rounded-xl bg-ink-50 hover:bg-ink-100 px-3 py-2.5 text-sm transition-colors">
                            <span class="flex items-center gap-2 text-ink-700"><x-icon name="users" class="w-4 h-4 text-brand-600" /> {{ __('المسجّلون') }}: <b class="ltr-nums">{{ $c->reg_total }}</b></span>
                            @if ($c->reg_new)
                                <span class="rounded-full bg-red-500 text-white text-[11px] font-bold px-2 py-0.5">{{ __(':count جديد', ['count' => $c->reg_new]) }}</span>
                            @endif
                        </a>
                        <div class="flex items-center justify-end gap-1 pt-3 border-t border-ink-100">
                            @unless ($loop->first)
                                <button type="button" class="btn-icon" wire:click="move({{ $c->id }}, -1)" title="{{ __('تقديم') }}" aria-label="{{ __('تقديم') }}"><x-icon name="chevron-up" class="w-4 h-4" /></button>
                            @endunless
                            @unless ($loop->last)
                                <button type="button" class="btn-icon" wire:click="move({{ $c->id }}, 1)" title="{{ __('تأخير') }}" aria-label="{{ __('تأخير') }}"><x-icon name="chevron-down" class="w-4 h-4" /></button>
                            @endunless
                            <button type="button" class="btn-icon" wire:click="openEdit({{ $c->id }})" title="{{ __('تعديل') }}" aria-label="{{ __('تعديل') }}"><x-icon name="pencil" class="w-4 h-4" /></button>
                            <button type="button" class="btn-icon {{ $c->is_published ? 'text-amber-600' : 'text-emerald-600' }}" wire:click="togglePublished({{ $c->id }})"
                                title="{{ $c->is_published ? __('إخفاء من الموقع') : __('إظهار في الموقع') }}" aria-label="{{ $c->is_published ? __('إخفاء من الموقع') : __('إظهار في الموقع') }}">
                                <x-icon :name="$c->is_published ? 'pause' : 'play'" class="w-4 h-4" />
                            </button>
                            <button type="button" class="btn-icon text-red-600" wire:click="confirmDelete({{ $c->id }})" title="{{ __('حذف') }}" aria-label="{{ __('حذف') }}"><x-icon name="trash-2" class="w-4 h-4" /></button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-ink-950/50" wire:click="closeModal"></div>
            <div class="relative w-full max-w-xl bg-white rounded-2xl shadow-popover overflow-hidden max-h-[92vh] flex flex-col">
                <div class="flex items-center justify-between px-5 py-4 border-b border-ink-100">
                    <h2 class="text-base font-bold text-ink-900">{{ $editingId ? __('تعديل دورة الموقع') : __('دورة جديدة في الموقع') }}</h2>
                    <button type="button" class="btn-icon" wire:click="closeModal" aria-label="{{ __('إغلاق') }}"><x-icon name="x" class="w-4 h-4" /></button>
                </div>
                <form wire:submit="save" class="p-5 space-y-4 overflow-y-auto">
                    <div>
                        <label class="block text-sm font-medium text-ink-700 mb-1.5">{{ __('اسم الدورة') }} *</label>
                        <input type="text" wire:model="title" class="input ps-3" placeholder="{{ __('مثال: دورة اللغة الإنجليزية') }}" />
                        @error('title') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-ink-700 mb-1.5">{{ __('التصنيف') }}</label>
                            <input type="text" wire:model="badge" list="site-badges" class="input ps-3" placeholder="{{ __('مثال: لغات حية') }}" />
                            <datalist id="site-badges">@foreach ($badges as $b)<option value="{{ $b }}">@endforeach</datalist>
                            <p class="text-[11px] text-ink-400 mt-1">{{ __('يظهر فوق الصورة، ويُستعمل لتصفية الدورات في الموقع.') }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-ink-700 mb-1.5">{{ __('المدة / التوقيت') }}</label>
                            <input type="text" wire:model="duration" class="input ps-3" placeholder="{{ __('مثال: 3 حصص في الأسبوع') }}" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-ink-700 mb-1.5">{{ __('وصف قصير') }}</label>
                        <textarea wire:model="description" rows="3" class="input ps-3 py-2" placeholder="{{ __('ماذا سيتعلم المشارك؟ لمن هذه الدورة؟') }}"></textarea>
                        @error('description') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-ink-700 mb-1.5">{{ __('الباقات والأثمنة') }}</label>
                        <textarea wire:model="packages" rows="4" dir="auto" class="input ps-3 py-2" placeholder="باقة شهر واحد | 250 درهم&#10;باقة 3 شهور | 500 درهم"></textarea>
                        <p class="text-[11px] text-ink-400 mt-1">{{ __('كل باقة في سطر: اسم الباقة | الثمن') }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-ink-700 mb-1.5">{{ __('صورة الدورة') }}</label>
                        @php $current = $editingId ? \App\Models\SiteCourse::find($editingId)?->imageUrl() : null; @endphp
                        @if ($photo)
                            <img src="{{ $photo->temporaryUrl() }}" alt="" class="w-36 h-24 object-cover rounded-xl mb-2">
                        @elseif ($current)
                            <div class="flex items-center gap-3 mb-2">
                                <img src="{{ $current }}" alt="" class="w-36 h-24 object-cover rounded-xl" onerror="this.remove()">
                                <label class="flex items-center gap-2 text-sm text-ink-600"><input type="checkbox" wire:model="remove_image" class="rounded border-ink-300 text-brand-600" /> {{ __('إزالة الصورة') }}</label>
                            </div>
                        @endif
                        <input type="file" wire:model="photo" accept=".jpg,.jpeg,.png,.webp" class="block w-full text-sm text-ink-600 file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700" />
                        <div wire:loading wire:target="photo" class="text-xs text-ink-400 mt-1">{{ __('جارٍ رفع الصورة...') }}</div>
                        @error('photo') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        <input type="url" wire:model="image_url" dir="ltr" class="input ps-3 mt-2" placeholder="{{ __('أو ألصق رابط صورة (https://...)') }}" />
                        @error('image_url') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        <p class="text-[11px] text-ink-400 mt-1">{{ __('JPG أو PNG أو WEBP حتى 5 ميجا.') }}</p>
                    </div>
                    <label class="flex items-center gap-2 text-sm text-ink-700">
                        <input type="checkbox" wire:model="is_published" class="rounded border-ink-300 text-brand-600" /> {{ __('تظهر في الموقع') }}
                    </label>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" class="btn-secondary" wire:click="closeModal">{{ __('إلغاء') }}</button>
                        <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="save,photo">
                            <x-icon name="check" class="w-4 h-4" /> {{ $editingId ? __('حفظ التغييرات') : __('إضافة') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($confirmingDeleteId)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-ink-950/50" wire:click="cancelDelete"></div>
            <div class="relative w-full max-w-sm bg-white rounded-2xl shadow-popover overflow-hidden p-5 text-center">
                <span class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-red-50 text-red-600 mx-auto mb-3"><x-icon name="trash-2" class="w-5 h-5" /></span>
                <h2 class="text-base font-bold text-ink-900 mb-1.5">{{ __('حذف الدورة من الموقع') }}</h2>
                <p class="text-sm text-ink-500 mb-5">{{ __('لن تظهر في الموقع. طلبات التسجيل فيها تبقى محفوظة.') }}</p>
                <div class="flex items-center justify-center gap-2">
                    <button type="button" class="btn-secondary" wire:click="cancelDelete">{{ __('إلغاء') }}</button>
                    <button type="button" class="btn-danger" wire:click="delete"><x-icon name="trash-2" class="w-4 h-4" /> {{ __('حذف') }}</button>
                </div>
            </div>
        </div>
    @endif
</div>
