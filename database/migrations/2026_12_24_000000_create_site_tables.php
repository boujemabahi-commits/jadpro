<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The center's public website (الموقع الإلكتروني): the courses it shows (site_courses) and the
 * sign-up requests visitors send from it (site_registrations). Both are tenant-owned; the site's
 * own settings (texts, WhatsApp number, on/off) live in tenants.settings['website'].
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete(); // set when imported from a center course
            $table->string('title');
            $table->string('badge', 80)->nullable();
            $table->text('description')->nullable();
            $table->string('image', 500)->nullable();   // uploads/site/… file or a full https:// link
            $table->json('packages')->nullable();        // [{"name": "...", "price": "..."}]
            $table->string('duration', 120)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['tenant_id', 'is_published', 'sort_order']);
        });

        Schema::create('site_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('site_course_id')->nullable()->constrained()->nullOnDelete();
            $table->string('course_title');              // kept even if the course is later deleted
            $table->string('package')->nullable();
            $table->string('full_name', 150);
            $table->string('phone', 40);
            $table->string('city', 100)->nullable();
            $table->text('goal')->nullable();
            $table->string('preferred_time', 20)->nullable();
            $table->string('status', 20)->default('new'); // new · contacted · enrolled · cancelled
            $table->text('notes')->nullable();
            $table->string('ip', 64)->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'site_course_id']);
            $table->index(['ip', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_registrations');
        Schema::dropIfExists('site_courses');
    }
};
