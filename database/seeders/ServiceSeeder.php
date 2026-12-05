<?php

namespace Database\Seeders;

use App\Enums\ServiceCategory;
use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            [
                'code' => 'SRV-EXAM',
                'name' => 'كشف طبي جديد',
                'category' => ServiceCategory::Consultation,
                'default_price' => 300.00,
                'is_active' => true,
            ],
            [
                'code' => 'SRV-FOLLOW',
                'name' => 'إعادة / متابعة',
                'category' => ServiceCategory::FollowUp,
                'default_price' => 150.00,
                'is_active' => true,
            ],
            [
                'code' => 'SRV-CONS',
                'name' => 'استشارة طبية',
                'category' => ServiceCategory::Consultation,
                'default_price' => 200.00,
                'is_active' => true,
            ],
            [
                'code' => 'SRV-ECG',
                'name' => 'رسم قلب كهربائي (ECG)',
                'category' => ServiceCategory::Procedure,
                'default_price' => 180.00,
                'is_active' => true,
            ],
            [
                'code' => 'SRV-SONAR',
                'name' => 'فحص بالموجات فوق الصوتية (سونار)',
                'category' => ServiceCategory::Procedure,
                'default_price' => 250.00,
                'is_active' => true,
            ],
            [
                'code' => 'SRV-DRESS',
                'name' => 'غيار جرح وتعقيم',
                'category' => ServiceCategory::Procedure,
                'default_price' => 100.00,
                'is_active' => true,
            ],
            [
                'code' => 'SRV-GLUCOSE',
                'name' => 'قياس سكر عشوائي',
                'category' => ServiceCategory::Lab,
                'default_price' => 40.00,
                'is_active' => true,
            ],
        ];

        foreach ($services as $service) {
            Service::updateOrCreate(
                ['code' => $service['code']],
                $service
            );
        }
    }
}
