<?php

namespace Tests\Feature;

use App\Models\SiteCourse;
use App\Models\SiteRegistration;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** The center's public website and its sign-up requests (الموقع الإلكتروني). */
class WebsiteTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function najah(): Tenant
    {
        return Tenant::where('slug', 'najah')->firstOrFail();
    }

    protected function course(Tenant $tenant, array $attrs = []): SiteCourse
    {
        return SiteCourse::withoutGlobalScopes()->create(array_merge([
            'tenant_id' => $tenant->id,
            'title' => 'دورة اللغة الإنجليزية',
            'packages' => [['name' => 'باقة شهر واحد', 'price' => '250 درهم'], ['name' => 'باقة 3 شهور', 'price' => '500 درهم']],
        ], $attrs));
    }

    protected function signUp(Tenant $tenant, SiteCourse $course, array $over = [], int $age = 10)
    {
        $ts = time() - $age;

        return $this->post('/site/'.$tenant->slug.'/register', array_merge([
            'course_id' => $course->id,
            'ts' => $ts,
            'sig' => Website::formSignature($tenant, $ts),
            'full_name' => 'سعاد العلوي',
            'phone' => '06 12 34 56 78',
            'city' => 'الدار البيضاء',
            'goal' => 'المحادثة للعمل',
            'package' => 'باقة 3 شهور — 500 درهم',
            'preferred_time' => 'evening',
        ], $over));
    }

    public function test_site_is_hidden_until_the_center_turns_it_on(): void
    {
        $tenant = $this->najah();
        $this->get('/site/najah')->assertNotFound();

        Website::save($tenant, ['enabled' => true]);
        $this->course($tenant);

        $this->get('/site/najah')->assertOk()->assertSee('دورة اللغة الإنجليزية')->assertSee($tenant->name);
    }

    public function test_hidden_courses_and_other_centers_courses_are_not_shown(): void
    {
        $tenant = $this->najah();
        Website::save($tenant, ['enabled' => true]);
        $this->course($tenant, ['title' => 'دورة مخفية', 'is_published' => false]);
        $this->course(Tenant::where('slug', 'moustaqbal')->first(), ['title' => 'دورة مركز آخر']);

        $this->get('/site/najah')->assertOk()->assertDontSee('دورة مخفية')->assertDontSee('دورة مركز آخر');
    }

    public function test_a_visitor_signs_up_and_the_request_is_saved_for_that_center(): void
    {
        $tenant = $this->najah();
        Website::save($tenant, ['enabled' => true]);
        $course = $this->course($tenant);

        $this->signUp($tenant, $course)->assertOk()->assertJson(['ok' => true])->assertHeader('Access-Control-Allow-Origin', '*');

        $r = SiteRegistration::withoutGlobalScopes()->sole();
        $this->assertSame($tenant->id, $r->tenant_id);
        $this->assertSame($course->id, $r->site_course_id);
        $this->assertSame('سعاد العلوي', $r->full_name);
        $this->assertSame('0612345678', $r->phone);
        $this->assertSame('الدار البيضاء', $r->city);
        $this->assertSame('باقة 3 شهور — 500 درهم', $r->package);
        $this->assertSame('evening', $r->preferred_time);
        $this->assertSame('new', $r->status);

        // A double click within minutes is not saved twice.
        $this->signUp($tenant, $course)->assertJson(['ok' => true]);
        $this->assertSame(1, SiteRegistration::withoutGlobalScopes()->count());
    }

    public function test_bad_or_forged_sign_ups_are_refused(): void
    {
        $tenant = $this->najah();
        Website::save($tenant, ['enabled' => true]);
        $course = $this->course($tenant);

        $this->signUp($tenant, $course, ['phone' => '12'])->assertJson(['ok' => false]);
        $this->signUp($tenant, $course, ['full_name' => ''])->assertJson(['ok' => false]);
        $this->signUp($tenant, $course, ['sig' => 'forged'])->assertJson(['ok' => false]);
        $this->signUp($tenant, $course, ['website' => 'spam'])->assertJson(['ok' => true]);   // honeypot: silently dropped
        $other = $this->course(Tenant::where('slug', 'moustaqbal')->first());
        $this->signUp($tenant, $other)->assertJson(['ok' => false]);                         // another center's course
        $this->signUp($tenant, $course, ['package' => 'باقة مزوّرة — 1 درهم', 'phone' => '0699999999'])->assertJson(['ok' => true]);

        $saved = SiteRegistration::withoutGlobalScopes()->get();
        $this->assertCount(1, $saved);
        $this->assertNull($saved->first()->package);
    }

    public function test_staff_see_only_their_own_centers_requests(): void
    {
        $najah = $this->najah();
        $other = Tenant::where('slug', 'moustaqbal')->first();
        foreach ([$najah, $other] as $t) {
            Website::save($t, ['enabled' => true]);
        }
        $this->signUp($najah, $this->course($najah), ['full_name' => 'طالب النجاح']);
        $this->signUp($other, $this->course($other), ['full_name' => 'طالب المستقبل', 'phone' => '0611111111']);

        $admin = User::where('email', 'admin@najah.test')->first();
        $this->actingAs($admin)->get('/website/registrations')->assertOk()->assertSee('طالب النجاح')->assertDontSee('طالب المستقبل');
        $this->actingAs($admin)->get('/website/courses')->assertOk();
        $this->actingAs($admin)->get('/website/settings')->assertOk();
        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('طلبات التسجيل');
    }

    public function test_staff_add_a_course_and_move_a_request_along(): void
    {
        $admin = User::where('email', 'admin@najah.test')->first();
        $this->actingAs($admin);

        Livewire::test(\App\Livewire\Website\Courses::class)
            ->call('openCreate')
            ->set('title', 'تكوين التجميل')
            ->set('packages', "الباقة الشاملة | 1500 درهم\n\nشهر | 400 درهم")
            ->call('save')->assertHasNoErrors();

        $course = SiteCourse::sole();
        $this->assertSame([['name' => 'الباقة الشاملة', 'price' => '1500 درهم'], ['name' => 'شهر', 'price' => '400 درهم']], $course->packageList());
        $this->assertSame($admin->tenant_id, $course->tenant_id);

        $reg = SiteRegistration::create(['tenant_id' => $admin->tenant_id, 'site_course_id' => $course->id, 'course_title' => $course->title, 'full_name' => 'X', 'phone' => '0600000000']);
        Livewire::test(\App\Livewire\Website\Registrations::class)->call('setStatus', $reg->id, 'enrolled');
        $this->assertSame('enrolled', $reg->fresh()->status);
    }

    public function test_an_outside_site_resolves_its_center(): void
    {
        $tenant = $this->najah();
        Website::save($tenant, ['enabled' => true, 'site_url' => 'https://dentalhubmaroc.com/centre.jad/']);
        $this->course($tenant);

        $this->get('/site/auto?from='.urlencode('https://dentalhubmaroc.com/centre.jad'))->assertOk()->assertHeader('X-Site-Courses', '1');
    }

    public function test_missing_page_for_a_guest_is_a_404_not_a_server_error(): void
    {
        $this->get('/no-such-page')->assertNotFound();
    }
}
