@php
    $tones = ['new' => 'bg-red-50 text-red-700 border-red-200', 'contacted' => 'bg-amber-50 text-amber-700 border-amber-200', 'enrolled' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'cancelled' => 'bg-ink-50 text-ink-500 border-ink-200'];
    $center = auth()->user()->tenant?->name;
    $wa = function (string $phone) {
        $d = preg_replace('/\D/', '', $phone);
        if (str_starts_with($d, '00')) { $d = substr($d, 2); }
        if (str_starts_with($d, '0')) { $d = '212'.substr($d, 1); }
        return $d;
    };
@endphp
<div>
    <x-page-header :title="__('طلبات التسجيل من الموقع')" :subtitle="__('كل من سجّل من موقع المركز، دورة بدورة: الاسم، الهاتف، المدينة، وماذا يريد أن يتعلم.')">
        <button type="button" class="btn-secondary" wire:click="export"><x-icon name="download" class="w-4 h-4" /> {{ __('تصدير Excel') }}</button>
    </x-page-header>

    {{-- الدورات: اضغط على دورة لرؤية جدول المسجّلين فيها --}}
    @if ($courses->isNotEmpty())
        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3 mb-6">
            <button type="button" wire:click="pickCourse('')" class="card p-4 text-start transition-colors {{ $courseFilter === '' ? 'ring-2 ring-brand-500' : 'hover:bg-ink-50' }}">
                <p class="text-xs text-ink-500 mb-1">{{ __('كل الدورات') }}</p>
                <p class="text-2xl font-extrabold text-ink-900 ltr-nums">{{ $courses->sum('reg_total') }}</p>
            </button>
            @foreach ($courses as $c)
                <button type="button" wire:key="cf-{{ $c->id }}" wire:click="pickCourse('{{ $c->id }}')" class="card p-4 text-start transition-colors {{ $courseFilter === (string) $c->id ? 'ring-2 ring-brand-500' : 'hover:bg-ink-50' }}">
                    <p class="text-xs text-ink-500 mb-1 truncate" title="{{ $c->title }}">{{ $c->title }}</p>
                    <div class="flex items-end justify-between gap-2">
                        <p class="text-2xl font-extrabold text-ink-900 ltr-nums">{{ $c->reg_total }}</p>
                        @if ($c->reg_new)
                            <span class="rounded-full bg-red-500 text-white text-[11px] font-bold px-2 py-0.5">{{ __(':count جديد', ['count' => $c->reg_new]) }}</span>
                        @endif
                    </div>
                </button>
            @endforeach
        </div>
    @endif

    <x-filter-bar>
        <div class="relative flex-1">
            <span class="absolute inset-y-0 start-0 flex items-center ps-3 text-ink-400"><x-icon name="search" class="w-4 h-4" /></span>
            <input type="text" wire:model.live.debounce.400ms="search" class="input" placeholder="{{ __('ابحث بالاسم أو الهاتف أو المدينة...') }}" />
        </div>
        <select class="select sm:w-52" wire:model.live="statusFilter">
            <option value="">{{ __('كل الحالات') }} ({{ $total }})</option>
            @foreach (\App\Models\SiteRegistration::STATUSES as $k => $label)
                <option value="{{ $k }}">{{ __($label) }} ({{ $counts[$k] ?? 0 }})</option>
            @endforeach
        </select>
    </x-filter-bar>

    <div class="card overflow-hidden relative">
        <div wire:loading.delay class="absolute inset-0 bg-white/60 z-10 flex items-center justify-center">
            <x-icon name="loader-circle" class="w-6 h-6 text-brand-600 animate-spin" />
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-ink-50 border-b border-ink-100">
                    <tr>
                        <th class="table-head-cell">{{ __('التاريخ') }}</th>
                        <th class="table-head-cell">{{ __('الاسم الكامل') }}</th>
                        <th class="table-head-cell">{{ __('الهاتف') }}</th>
                        <th class="table-head-cell">{{ __('المدينة') }}</th>
                        @if ($courseFilter === '') <th class="table-head-cell">{{ __('الدورة') }}</th> @endif
                        <th class="table-head-cell">{{ __('ماذا يريد أن يتعلم') }}</th>
                        <th class="table-head-cell">{{ __('الحالة') }}</th>
                        <th class="table-head-cell"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-100">
                    @forelse ($registrations as $r)
                        <tr class="hover:bg-ink-50/70 transition-colors align-top" wire:key="rg-{{ $r->id }}">
                            <td class="table-cell whitespace-nowrap ltr-nums text-xs text-ink-500">{{ $r->created_at->format('Y-m-d') }}<br>{{ $r->created_at->format('H:i') }}</td>
                            <td class="table-cell font-semibold text-ink-800">{{ $r->full_name }}</td>
                            <td class="table-cell whitespace-nowrap"><a href="tel:{{ $r->phone }}" dir="ltr" class="ltr-nums text-brand-700 hover:underline">{{ $r->phone }}</a></td>
                            <td class="table-cell">{{ $r->city }}</td>
                            @if ($courseFilter === '') <td class="table-cell">{{ $r->siteCourse?->title ?? $r->course_title }}</td> @endif
                            <td class="table-cell text-sm min-w-[14rem]">
                                <div class="flex flex-wrap gap-1 mb-1">
                                    @if ($r->package) <span class="rounded-full bg-violet-50 text-violet-700 px-2 py-0.5 text-[11px] font-semibold">{{ $r->package }}</span> @endif
                                    @if ($r->preferred_time) <span class="rounded-full bg-blue-50 text-blue-700 px-2 py-0.5 text-[11px] font-semibold">{{ __(\App\Models\SiteRegistration::TIMES[$r->preferred_time] ?? '') }}</span> @endif
                                </div>
                                @if ($r->goal) <p class="text-ink-600 whitespace-pre-line">{{ $r->goal }}</p> @endif
                                @if ($notesId === $r->id)
                                    <form wire:submit="saveNotes" class="mt-2 flex gap-2">
                                        <input type="text" wire:model="notes" class="input ps-3 py-1.5 text-sm" placeholder="{{ __('ملاحظة داخلية (لا تظهر للمسجّل)') }}" autofocus />
                                        <button type="submit" class="btn-primary py-1.5">{{ __('حفظ') }}</button>
                                        <button type="button" class="btn-secondary py-1.5" wire:click="cancelNotes">{{ __('إلغاء') }}</button>
                                    </form>
                                @elseif ($r->notes)
                                    <p class="mt-1 text-xs text-brand-700"><x-icon name="notebook-pen" class="w-3 h-3 inline" /> {{ $r->notes }}</p>
                                @endif
                            </td>
                            <td class="table-cell">
                                <select class="rounded-lg border px-2 py-1.5 text-xs font-semibold {{ $tones[$r->status] ?? '' }}" wire:change="setStatus({{ $r->id }}, $event.target.value)">
                                    @foreach (\App\Models\SiteRegistration::STATUSES as $k => $label)
                                        <option value="{{ $k }}" @selected($r->status === $k)>{{ __($label) }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="table-cell whitespace-nowrap">
                                <a class="btn-icon text-emerald-600" target="_blank" rel="noopener" title="WhatsApp" aria-label="WhatsApp"
                                    href="https://wa.me/{{ $wa($r->phone) }}?text={{ rawurlencode(__('السلام عليكم :name، معك :center بخصوص تسجيلك في :course.', ['name' => $r->full_name, 'center' => $center, 'course' => $r->siteCourse?->title ?? $r->course_title])) }}">
                                    <x-icon name="phone" class="w-4 h-4" />
                                </a>
                                <button type="button" class="btn-icon" wire:click="editNotes({{ $r->id }})" title="{{ __('ملاحظة') }}" aria-label="{{ __('ملاحظة') }}"><x-icon name="notebook-pen" class="w-4 h-4" /></button>
                                <button type="button" class="btn-icon text-red-600" wire:click="confirmDelete({{ $r->id }})" title="{{ __('حذف') }}" aria-label="{{ __('حذف') }}"><x-icon name="trash-2" class="w-4 h-4" /></button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><x-empty-state icon="inbox" :title="__('لا توجد طلبات تسجيل هنا بعد')" :description="__('عندما يسجّل شخص من موقع المركز يظهر هنا.')" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-livewire-pagination :paginator="$registrations" />
    </div>

    @if ($confirmingDeleteId)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-ink-950/50" wire:click="cancelDelete"></div>
            <div class="relative w-full max-w-sm bg-white rounded-2xl shadow-popover overflow-hidden p-5 text-center">
                <span class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-red-50 text-red-600 mx-auto mb-3"><x-icon name="trash-2" class="w-5 h-5" /></span>
                <h2 class="text-base font-bold text-ink-900 mb-5">{{ __('حذف طلب التسجيل؟') }}</h2>
                <div class="flex items-center justify-center gap-2">
                    <button type="button" class="btn-secondary" wire:click="cancelDelete">{{ __('إلغاء') }}</button>
                    <button type="button" class="btn-danger" wire:click="delete"><x-icon name="trash-2" class="w-4 h-4" /> {{ __('حذف') }}</button>
                </div>
            </div>
        </div>
    @endif
</div>
