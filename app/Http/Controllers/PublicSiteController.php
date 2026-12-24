<?php

namespace App\Http\Controllers;

use App\Models\Scopes\TenantScope;
use App\Models\SiteCourse;
use App\Models\SiteRegistration;
use App\Models\Tenant;
use App\Support\Website;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The center's public website, served by JadPro: /site/{slug} shows the courses managed in
 * «الموقع الإلكتروني», and /site/{slug}/register stores a visitor's sign-up request.
 * An outside site (e.g. dentalhubmaroc.com/centre.jad) shows the same page through /site/auto.
 * Guests have no tenant, so every query names the tenant explicitly (and drops TenantScope,
 * which would otherwise narrow it to a signed-in staff member's own center).
 */
class PublicSiteController extends Controller
{
    public function show(string $slug)
    {
        $tenant = Tenant::where('slug', $slug)->firstOrFail();
        abort_unless(Website::enabled($tenant), 404);

        return $this->render($tenant);
    }

    /** Used by an outside site that shows this page as its own: ?from=<its address>. */
    public function auto(Request $request)
    {
        $tenant = Website::resolveFromUrl((string) $request->query('from', ''));
        abort_unless($tenant, 404);

        return $this->render($tenant);
    }

    protected function render(Tenant $tenant)
    {
        $courses = SiteCourse::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)->published()
            ->orderBy('sort_order')->orderBy('id')->get();
        $ts = time();

        return response()->view('site.public', [
            'tenant' => $tenant,
            'site' => Website::get($tenant),
            'courses' => $courses,
            'ts' => $ts,
            'sig' => Website::formSignature($tenant, $ts),
            'registerUrl' => url('/site/'.$tenant->slug.'/register'),
        ])->header('X-Site-Courses', (string) $courses->count())
          ->header('Cache-Control', 'no-store');
    }

    public function register(Request $request, string $slug): JsonResponse
    {
        $tenant = Tenant::where('slug', $slug)->first();
        if (! $tenant || ! Website::enabled($tenant)) {
            return $this->reply(false, 'الموقع غير متاح حالياً.', 404);
        }

        // Bots fill the hidden field; answer "ok" without saving anything.
        if (trim((string) $request->input('website', '')) !== '') {
            return $this->reply(true);
        }
        $ts = (int) $request->input('ts', 0);
        if (! $ts || ! hash_equals(Website::formSignature($tenant, $ts), (string) $request->input('sig', '')) || time() - $ts > 2 * 86400) {
            return $this->reply(false, 'انتهت صلاحية الصفحة، حدّثها ثم أعد المحاولة.');
        }
        if (time() - $ts < 3) {
            return $this->reply(true);
        }

        $course = SiteCourse::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)->published()
            ->find((int) $request->input('course_id'));
        if (! $course) {
            return $this->reply(false, 'هذه الدورة غير متاحة الآن.');
        }

        $line = fn (string $k, int $max) => mb_substr(trim(preg_replace('/\s+/u', ' ', (string) $request->input($k, ''))), 0, $max);
        $name = $line('full_name', 150);
        $city = $line('city', 100);
        $goal = mb_substr(trim((string) $request->input('goal', '')), 0, 1000);
        $phone = preg_replace('/[^\d+]/', '', (string) $request->input('phone', ''));
        $digits = preg_replace('/\D/', '', $phone);
        $time = array_key_exists((string) $request->input('preferred_time'), SiteRegistration::TIMES) ? (string) $request->input('preferred_time') : null;
        $package = $line('package', 190);
        $known = array_map([SiteCourse::class, 'packageLabel'], $course->packageList());
        if (! in_array($package, $known, true)) {
            $package = null;
        }

        if (mb_strlen($name) < 2) {
            return $this->reply(false, 'اكتب اسمك الكامل.');
        }
        if (strlen($digits) < 9 || strlen($digits) > 15) {
            return $this->reply(false, 'اكتب رقم هاتف صحيح، مثال: 0612345678');
        }
        if (mb_strlen($city) < 2) {
            return $this->reply(false, 'اكتب مدينتك.');
        }

        $ip = (string) $request->ip();
        $q = SiteRegistration::withoutGlobalScope(TenantScope::class);
        if ((clone $q)->where('ip', $ip)->where('created_at', '>', now()->subHour())->count() >= 6) {
            return $this->reply(false, 'أرسلت طلبات كثيرة، حاول بعد قليل أو راسلنا على واتساب.');
        }
        // Same phone, same course, within 10 minutes: a double click, already saved.
        if ((clone $q)->where('tenant_id', $tenant->id)->where('site_course_id', $course->id)->where('phone', $phone)->where('created_at', '>', now()->subMinutes(10))->exists()) {
            return $this->reply(true);
        }

        SiteRegistration::create([
            'tenant_id' => $tenant->id,
            'site_course_id' => $course->id,
            'course_title' => $course->title,
            'package' => $package,
            'full_name' => $name,
            'phone' => $phone,
            'city' => $city,
            'goal' => $goal !== '' ? $goal : null,
            'preferred_time' => $time,
            'ip' => $ip,
        ]);

        return $this->reply(true);
    }

    protected function reply(bool $ok, string $error = '', int $status = 200): JsonResponse
    {
        // The form may be shown on the center's own domain, so the answer is readable cross-site.
        // No cookies are involved (CSRF is off for this route; it is protected by the signed form).
        return response()->json($ok ? ['ok' => true] : ['ok' => false, 'error' => $error], $status)
            ->header('Access-Control-Allow-Origin', '*');
    }
}
