<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->json('drug_allergies')->nullable()->after('medical_history');
            $table->json('chronic_diseases')->nullable()->after('drug_allergies');
            $table->text('clinical_alert_notes')->nullable()->after('chronic_diseases');
            $table->boolean('is_pregnant_or_lactating')->default(false)->after('clinical_alert_notes');
            $table->string('blood_type', 10)->nullable()->after('blood_group');
        });
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->dropColumn([
                'drug_allergies',
                'chronic_diseases',
                'clinical_alert_notes',
                'is_pregnant_or_lactating',
                'blood_type',
            ]);
        });
    }
};
