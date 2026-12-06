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
            'doctor_bio' => 'خبرة تتجاوز 12 عاماً في تشخيص وعلاج الأمراض الباطنية والمزمنة وفق أحدث البروتوكولات الطبية العالمية، مع متابعة دقيقة لكل مريض عبر ملف طبي إلكتروني متكامل.',
            'years_of_experience' => 12,
            'phone' => '01000000000',
            'address' => 'القاهرة — مدينة نصر، شارع عباس العقاد',
            'map_url' => null,
            'consultation_fee' => 300.00,
            'follow_up_fee' => 150.00,
            'urgent_consultation_fee' => 200.00,
            'working_hours_label' => null,
        ]);
    }
}
