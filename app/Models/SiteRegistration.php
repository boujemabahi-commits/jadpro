<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** A sign-up request sent from the center's public website (طلب تسجيل من الموقع). */
class SiteRegistration extends Model
{
    use BelongsToTenant;

    public const STATUSES = [
        'new' => 'جديد',
        'contacted' => 'تم التواصل',
        'enrolled' => 'سُجّل',
        'cancelled' => 'ملغى',
    ];

    public const TIMES = [
        'morning' => 'صباحاً',
        'afternoon' => 'بعد الزوال',
        'evening' => 'مساءً',
        'weekend' => 'نهاية الأسبوع',
    ];

    protected $fillable = [
        'tenant_id', 'site_course_id', 'course_title', 'package', 'full_name', 'phone',
        'city', 'goal', 'preferred_time', 'status', 'notes', 'ip',
    ];

    public function siteCourse()
    {
        return $this->belongsTo(SiteCourse::class)->withTrashed();
    }
}
