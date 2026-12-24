<?php

namespace App\Livewire\Website;

use App\Models\SiteCourse;
use App\Models\SiteRegistration;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * طلبات التسجيل: everyone who signed up from the center's website, course by course —
 * name, phone, city, what they want to learn — with a status the staff move along
 * (new → contacted → enrolled / cancelled), an internal note and a WhatsApp button.
 */
class Registrations extends Component
{
    use WithPagination;

    #[Url(as: 'course', history: true)]
    public string $courseFilter = '';

    #[Url(as: 'status', history: true)]
    public string $statusFilter = '';

    #[Url(as: 'q', history: true)]
    public string $search = '';

    public ?int $notesId = null;

    public string $notes = '';

    public ?int $confirmingDeleteId = null;

    public function updatingCourseFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function pickCourse(string $id): void
    {
        $this->courseFilter = $this->courseFilter === $id ? '' : $id;
        $this->resetPage();
    }

    public function setStatus(int $id, string $status): void
    {
        if (! array_key_exists($status, SiteRegistration::STATUSES)) {
            return;
        }
        SiteRegistration::findOrFail($id)->update(['status' => $status]);
        $this->dispatch('toast', message: __('تم تحديث الحالة'));
    }

    public function editNotes(int $id): void
    {
        $this->notesId = $id;
        $this->notes = (string) SiteRegistration::findOrFail($id)->notes;
    }

    public function saveNotes(): void
    {
        $this->validate(['notes' => ['nullable', 'string', 'max:2000']]);
        SiteRegistration::findOrFail($this->notesId)->update(['notes' => trim($this->notes) ?: null]);
        $this->notesId = null;
        $this->notes = '';
        $this->dispatch('toast', message: __('تم حفظ الملاحظة'));
    }

    public function cancelNotes(): void
    {
        $this->notesId = null;
        $this->notes = '';
    }

    public function confirmDelete(int $id): void
    {
        $this->confirmingDeleteId = $id;
    }

    public function cancelDelete(): void
    {
        $this->confirmingDeleteId = null;
    }

    public function delete(): void
    {
        if ($this->confirmingDeleteId) {
            SiteRegistration::findOrFail($this->confirmingDeleteId)->delete();
            $this->dispatch('toast', message: __('تم حذف الطلب'));
        }
        $this->confirmingDeleteId = null;
    }

    protected function query()
    {
        return SiteRegistration::query()
            ->when($this->courseFilter !== '', fn ($q) => $q->where('site_course_id', (int) $this->courseFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when(trim($this->search) !== '', function ($q) {
                $s = '%'.trim($this->search).'%';
                $q->where(fn ($w) => $w->where('full_name', 'like', $s)->orWhere('phone', 'like', $s)->orWhere('city', 'like', $s)->orWhere('goal', 'like', $s));
            });
    }

    /** Excel-readable CSV of the current view (UTF-8 with BOM for Arabic). */
    public function export(): StreamedResponse
    {
        $rows = $this->query()->with('siteCourse')->latest('id')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [__('التاريخ'), __('الاسم الكامل'), __('الهاتف'), __('المدينة'), __('الدورة'), __('الباقة'), __('ماذا يريد أن يتعلم'), __('الوقت المناسب'), __('الحالة'), __('ملاحظات')]);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->created_at->format('Y-m-d H:i'), $r->full_name, $r->phone, $r->city,
                    $r->siteCourse?->title ?? $r->course_title, $r->package, $r->goal,
                    $r->preferred_time ? __(SiteRegistration::TIMES[$r->preferred_time] ?? '') : '',
                    __(SiteRegistration::STATUSES[$r->status] ?? $r->status), $r->notes,
                ]);
            }
            fclose($out);
        }, 'inscriptions-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function render()
    {
        $counts = SiteRegistration::query()
            ->when($this->courseFilter !== '', fn ($q) => $q->where('site_course_id', (int) $this->courseFilter))
            ->selectRaw('status, COUNT(*) AS n')->groupBy('status')->pluck('n', 'status');

        return view('livewire.website.registrations', [
            'registrations' => $this->query()->with('siteCourse')->latest('id')->paginate(25),
            'courses' => SiteCourse::withTrashed()->withCount([
                'registrations as reg_total',
                'registrations as reg_new' => fn ($q) => $q->where('status', 'new'),
            ])->orderBy('sort_order')->orderBy('id')->get()
                ->filter(fn ($c) => ! $c->trashed() || $c->reg_total > 0)->values(),
            'counts' => $counts,
            'total' => (int) $counts->sum(),
        ])->extends('layouts.app')->section('content')->title(__('طلبات التسجيل'));
    }
}
