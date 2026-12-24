<?php

namespace App\Livewire\Website;

use App\Models\Course;
use App\Models\Package;
use App\Models\SiteCourse;
use App\Support\Website;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * دورات الموقع: the courses the center's public website shows. Each one has its packages and
 * prices, a picture, and a count of the people who signed up for it from the site.
 */
class Courses extends Component
{
    use WithFileUploads;

    public bool $showModal = false;

    public ?int $editingId = null;

    public ?int $confirmingDeleteId = null;

    public string $title = '';

    public string $badge = '';

    public string $description = '';

    public string $packages = '';

    public string $duration = '';

    public string $image_url = '';

    public $photo = null;

    public bool $remove_image = false;

    public bool $is_published = true;

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:2', 'max:190'],
            'badge' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:1500'],
            'packages' => ['nullable', 'string', 'max:3000'],
            'duration' => ['nullable', 'string', 'max:120'],
            'image_url' => ['nullable', 'url:https,http', 'max:500'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'is_published' => ['boolean'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'title' => __('اسم الدورة'),
            'badge' => __('التصنيف'),
            'description' => __('وصف قصير'),
            'packages' => __('الباقات والأثمنة'),
            'image_url' => __('رابط الصورة'),
            'photo' => __('الصورة'),
        ];
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->editingId = null;
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $c = SiteCourse::findOrFail($id);
        $this->resetForm();
        $this->editingId = $c->id;
        $this->title = $c->title;
        $this->badge = (string) $c->badge;
        $this->description = (string) $c->description;
        $this->packages = $c->packagesText();
        $this->duration = (string) $c->duration;
        $this->image_url = preg_match('#^https?://#i', (string) $c->image) ? (string) $c->image : '';
        $this->is_published = $c->is_published;
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
        $this->resetValidation();
    }

    protected function resetForm(): void
    {
        $this->reset(['title', 'badge', 'description', 'packages', 'duration', 'image_url', 'photo', 'remove_image', 'is_published']);
    }

    public function save(): void
    {
        $this->title = trim($this->title);
        $data = $this->validate();
        $course = $this->editingId ? SiteCourse::findOrFail($this->editingId) : new SiteCourse;

        $image = $course->image;
        if ($this->photo) {
            $dir = public_path('uploads/site');
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $name = 'course-'.Str::random(16).'.'.strtolower($this->photo->guessExtension() ?: 'jpg');
            copy($this->photo->getRealPath(), $dir.'/'.$name);
            $image = 'uploads/site/'.$name;
        } elseif (trim($data['image_url'] ?? '') !== '') {
            $image = trim($data['image_url']);
        } elseif ($this->remove_image) {
            $image = null;
        }

        $course->fill([
            'title' => $data['title'],
            'badge' => trim((string) $data['badge']) ?: null,
            'description' => trim((string) $data['description']) ?: null,
            'packages' => SiteCourse::parsePackages((string) $data['packages']),
            'duration' => trim((string) $data['duration']) ?: null,
            'image' => $image,
            'is_published' => (bool) $data['is_published'],
        ]);
        if (! $course->exists) {
            $course->sort_order = (int) SiteCourse::max('sort_order') + 1;
        }
        $course->save();

        $this->dispatch('toast', message: $this->editingId ? __('تم تحديث الدورة') : __('تمت إضافة الدورة إلى الموقع'));
        $this->closeModal();
    }

    public function togglePublished(int $id): void
    {
        $c = SiteCourse::findOrFail($id);
        $c->is_published = ! $c->is_published;
        $c->save();
        $this->dispatch('toast', message: $c->is_published ? __('الدورة تظهر الآن في الموقع') : __('تم إخفاء الدورة من الموقع'));
    }

    public function move(int $id, int $dir): void
    {
        $ids = SiteCourse::orderBy('sort_order')->orderBy('id')->pluck('id')->all();
        $i = array_search($id, $ids, true);
        $j = $i === false ? false : $i + ($dir < 0 ? -1 : 1);
        if ($i === false || ! isset($ids[$j])) {
            return;
        }
        [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        foreach ($ids as $k => $cid) {
            SiteCourse::whereKey($cid)->update(['sort_order' => $k + 1]);
        }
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
            // Soft delete: the people who signed up keep the course name in their row.
            SiteCourse::findOrFail($this->confirmingDeleteId)->delete();
            $this->dispatch('toast', message: __('تم حذف الدورة من الموقع'));
        }
        $this->confirmingDeleteId = null;
    }

    /** Creates a site course for every center course not on the site yet, with its packages. */
    public function importCenterCourses(): void
    {
        $existing = SiteCourse::withTrashed()->whereNotNull('course_id')->pluck('course_id')->all();
        $order = (int) SiteCourse::max('sort_order');
        $added = 0;
        $packages = Package::active()->get();

        foreach (Course::orderBy('name')->get() as $course) {
            if (in_array($course->id, $existing, true)) {
                continue;
            }
            $list = [['name' => __('شهر واحد'), 'price' => mad((int) $course->price)]];
            foreach ($packages->filter(fn ($p) => $p->course_id === null || $p->course_id === $course->id) as $p) {
                $list[] = ['name' => $p->name, 'price' => mad($p->priceFor($course))];
            }
            SiteCourse::create([
                'course_id' => $course->id,
                'title' => $course->name,
                'packages' => $course->price ? $list : array_slice($list, 1),
                'sort_order' => ++$order,
                'is_published' => true,
            ]);
            $added++;
        }

        $this->dispatch('toast', message: $added ? __('تمت إضافة :count دورة إلى الموقع', ['count' => $added]) : __('كل دورات المركز موجودة في الموقع'));
    }

    public function render()
    {
        $tenant = auth()->user()->tenant;

        return view('livewire.website.courses', [
            'courses' => SiteCourse::withCount([
                'registrations as reg_total',
                'registrations as reg_new' => fn ($q) => $q->where('status', 'new'),
            ])->orderBy('sort_order')->orderBy('id')->get(),
            'centerCourses' => Course::count(),
            'enabled' => Website::enabled($tenant),
            'publicUrl' => Website::publicUrl($tenant),
            'badges' => SiteCourse::whereNotNull('badge')->distinct()->orderBy('badge')->pluck('badge'),
        ])->extends('layouts.app')->section('content')->title(__('دورات الموقع'));
    }
}
