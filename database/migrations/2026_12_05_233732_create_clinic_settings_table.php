<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinic_settings', function (Blueprint $table) {
            $table->id();
            $table->string('clinic_name')->default('عيادة د. كود');
            $table->string('doctor_name')->default('د. أحمد محمود');
            $table->string('doctor_specialty')->default('أخصائي الباطنة والطب العام');
            $table->string('doctor_qualifications')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('address')->nullable();
            $table->string('logo_path')->nullable();
            $table->decimal('consultation_fee', 10, 2)->default(300.00);
            $table->decimal('follow_up_fee', 10, 2)->default(150.00);
            $table->decimal('urgent_consultation_fee', 10, 2)->default(200.00);
            $table->string('working_hours_label')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_settings');
    }
};
