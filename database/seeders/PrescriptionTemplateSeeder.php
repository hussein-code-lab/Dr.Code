<?php

namespace Database\Seeders;

use App\Models\PrescriptionTemplate;
use Illuminate\Database\Seeder;

class PrescriptionTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'name' => 'بروتوكول نزلة برد والتهاب حلق حاد',
                'diagnosis' => 'التهاب حاد بالجهاز التنفسي العلوي (نزلة برد موسمية)',
                'clinical_notes' => 'متابعة درجة الحرارة ومراجعة العيادة في حال استمرار الحمى لأكثر من 72 ساعة.',
                'default_instructions' => 'الراحة التامة، الإكثار من السوائل الدافئة، والغرغرة بماء دافئ وملح مرتين يومياً.',
                'items' => [
                    [
                        'medicine_name' => 'Panadol Extra 500mg',
                        'dosage' => 'قرصان',
                        'frequency' => 'كل 8 ساعات عند اللزوم',
                        'duration' => 'لمدة 5 أيام',
                        'notes' => 'بعد الأكل لتخفيض الحرارة وتسكين الألم',
                        'sort_order' => 1,
                    ],
                    [
                        'medicine_name' => 'Congestal Tablets',
                        'dosage' => 'قرص واحد',
                        'frequency' => 'كل 8 ساعات',
                        'duration' => 'لمدة 5 أيام',
                        'notes' => 'بعد الأكل — قد يسبب النعاس',
                        'sort_order' => 2,
                    ],
                    [
                        'medicine_name' => 'Vitamin C 1000mg Effervescent',
                        'dosage' => 'قرص فوار',
                        'frequency' => 'مرة واحدة يومياً',
                        'duration' => 'لمدة 7 أيام',
                        'notes' => 'يُذاب في نصف كوب ماء بعد الإفطار',
                        'sort_order' => 3,
                    ],
                ],
            ],
            [
                'name' => 'بروتوكول التهاب المعدة وارتجاع المريء (GERD)',
                'diagnosis' => 'التهاب جدار المعدة وارتجاع حمضي مريئي',
                'clinical_notes' => 'يُنصح بعمل تحليل جرثومة المعدة بالبراز في حال تكرار الأعراض.',
                'default_instructions' => 'تجنب الأطعمة الدسمة والحارة والمنبهات، وعدم الاستلقاء مباشرة بعد تناول الطعام لمدة ساعتين.',
                'items' => [
                    [
                        'medicine_name' => 'Controloc 40mg',
                        'dosage' => 'قرص واحد',
                        'frequency' => 'مرة واحدة يومياً',
                        'duration' => 'لمدة 14 يوماً',
                        'notes' => 'قبل الإفطار بنصف ساعة',
                        'sort_order' => 1,
                    ],
                    [
                        'medicine_name' => 'Gaviscon Advance Suspension',
                        'dosage' => 'ملعقة كبيرة (10 مل)',
                        'frequency' => '3 مرات يومياً',
                        'duration' => 'لمدة 10 أيام',
                        'notes' => 'بعد الأكل وقبل النوم',
                        'sort_order' => 2,
                    ],
                    [
                        'medicine_name' => 'Motinorm 10mg',
                        'dosage' => 'قرص واحد',
                        'frequency' => '3 مرات يومياً',
                        'duration' => 'لمدة 7 أيام',
                        'notes' => 'قبل الوجبات بربع ساعة',
                        'sort_order' => 3,
                    ],
                ],
            ],
            [
                'name' => 'بروتوكول متابعة ارتفاع ضغط الدم (المرحلة الأولى)',
                'diagnosis' => 'ارتفاع أولي في ضغط الدم الشرياني',
                'clinical_notes' => 'تسجيل قراءات الضغط يومياً لمدة أسبوعين وإحضار الجدول في زيارة المتابعة.',
                'default_instructions' => 'تقليل الملح في الطعام، ممارسة المشي 30 دقيقة يومياً، والالتزام بموعد الدواء بانتظام.',
                'items' => [
                    [
                        'medicine_name' => 'Concor 5mg',
                        'dosage' => 'قرص واحد',
                        'frequency' => 'مرة واحدة صباحاً',
                        'duration' => 'لمدة 30 يوماً',
                        'notes' => 'بعد الإفطار بانتظام دون توقف مفاجئ',
                        'sort_order' => 1,
                    ],
                    [
                        'medicine_name' => 'Aspocid 75mg',
                        'dosage' => 'قرص واحد',
                        'frequency' => 'مرة واحدة يومياً',
                        'duration' => 'لمدة 30 يوماً',
                        'notes' => 'بعد الغداء',
                        'sort_order' => 2,
                    ],
                ],
            ],
        ];

        foreach ($templates as $templateData) {
            $items = $templateData['items'];
            unset($templateData['items']);

            $template = PrescriptionTemplate::updateOrCreate(
                ['name' => $templateData['name']],
                array_merge($templateData, ['is_active' => true])
            );

            $template->items()->delete();
            $template->items()->createMany($items);
        }
    }
}
