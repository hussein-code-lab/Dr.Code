<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinic_settings', function (Blueprint $table) {
            $table->string('doctor_photo_path')->nullable()->after('logo_path');
            $table->text('doctor_bio')->nullable()->after('doctor_qualifications');
            $table->unsignedTinyInteger('years_of_experience')->nullable()->after('doctor_bio');
            $table->string('map_url')->nullable()->after('address');
        });
    }

    public function down(): void
    {
        Schema::table('clinic_settings', function (Blueprint $table) {
            $table->dropColumn([
                'doctor_photo_path',
                'doctor_bio',
                'years_of_experience',
                'map_url',
            ]);
        });
    }
};
