<?php

namespace Database\Seeders;

use App\Services\Settings\ClinicSettingsService;
use Illuminate\Database\Seeder;

class ClinicSettingSeeder extends Seeder
{
    public function run(): void
    {
        app(ClinicSettingsService::class)->update([
            'clinic_name' => (string) config('services.whatsapp.clinic_name', 'عيادة د. كود'),
            'doctor_name' => 'د. أحمد محمود',
            'doctor_specialty' => 'استشاري الباطنة والطب العام',
            'doctor_qualifications' => 'زمالة الكلية الملكية للأطباء — دكتوراه الأمراض الباطنية',
            'phone' => '01000000000',
            'address' => 'القاهرة — مدينة نصر، شارع عباس العقاد',
            'consultation_fee' => 300.00,
            'follow_up_fee' => 150.00,
            'urgent_consultation_fee' => 200.00,
            'working_hours_label' => null,
        ]);
    }
}
