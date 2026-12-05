<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->unsignedTinyInteger('day_of_week')->index();
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedInteger('max_bookings')->default(30);
            $table->unsignedInteger('slot_duration_minutes')->default(15);
            $table->boolean('is_working_day')->default(true);
            $table->timestamps();

            $table->unique(['doctor_id', 'day_of_week']);
        });

        Schema::create('doctor_exceptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->date('exception_date')->index();
            $table->string('type')->index();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->unsignedInteger('max_bookings')->nullable();
            $table->string('reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_exceptions');
        Schema::dropIfExists('doctor_schedules');
    }
};
