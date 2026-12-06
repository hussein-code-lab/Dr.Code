<?php

namespace Database\Seeders;

use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\BloodGroup;
use App\Enums\CashShiftStatus;
use App\Enums\ExpenseCategory;
use App\Enums\ExpensePaymentMethod;
use App\Enums\Gender;
use App\Enums\InvoiceStatus;
use App\Enums\MedicalAttachmentType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Enums\ServiceCategory;
use App\Enums\WhatsappLogStatus;
use App\Enums\WhatsappMessageType;
use App\Models\Admin;
use App\Models\Appointment;
use App\Models\CashShift;
use App\Models\Consultation;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\MedicalAttachment;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\PatientVitals;
use App\Models\Payment;
use App\Models\Prescription;
use App\Models\PrescriptionTemplate;
use App\Models\Service;
use App\Models\WhatsappLog;
use App\Services\Settings\ClinicSettingsService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DemoClinicSeeder extends Seeder
{
    private const string TZ = 'Africa/Cairo';

    public function run(): void
    {
        $now = Carbon::now(self::TZ);
        $today = Carbon::today(self::TZ);

        $this->seedClinicSettings();
        $services = $this->seedServices();
        $this->seedMedicines();

        $doctor = Admin::where('email', 'doctor@admin.com')->first();
        $receptionist = Admin::where('email', 'reception@admin.com')->first();
        $accountant = Admin::where('email', 'accountant@admin.com')->first();

        $this->seedPrescriptionTemplates($doctor);

        DB::transaction(function () use ($today, $now, $services, $doctor, $receptionist, $accountant): void {
            $patients = $this->seedPatients();
            $this->seedPatientVitalsHistory($patients, $doctor, $now);
            $this->seedMedicalAttachments($patients, $doctor, $today);

            [$pastAppointments, $todayAppointments] = $this->seedAppointmentsAndConsultations($patients, $doctor, $today, $now);
            $this->seedFinancialData($patients, $services, $pastAppointments, $todayAppointments, $receptionist, $accountant, $today, $now);
            $this->seedWhatsappLogs($patients, $pastAppointments, $todayAppointments, $receptionist, $now);
        });
    }

    private function seedClinicSettings(): void
    {
        app(ClinicSettingsService::class)->update([
            'clinic_name' => 'عيادة د. أحمد المنصوري',
            'doctor_name' => 'د. أحمد المنصوري',
            'doctor_specialty' => 'استشاري الباطنة العامة والغدد الصماء والسكري',
            'doctor_qualifications' => 'دكتوراه الأمراض الباطنية والغدد الصماء — زمالة الكلية الملكية البريطانية',
            'doctor_bio' => 'خبرة تتجاوز 14 عاماً في تشخيص وعلاج الأمراض الباطنية والغدد الصماء والسكري وضبط ضغط الدم وفق أحدث البروتوكولات الطبية العالمية، مع متابعة دقيقة لكل حالة بملف طبي إلكتروني آمن.',
            'years_of_experience' => 14,
            'phone' => '01001234567',
            'address' => 'المنصورة - شارع الجمهورية، برج الأطباء، الدور الثالث',
            'map_url' => 'https://maps.google.com/?q=31.0409,31.3785',
            'consultation_fee' => 350.00,
            'follow_up_fee' => 150.00,
            'urgent_consultation_fee' => 250.00,
            'working_hours_label' => null,
        ]);
    }

    /**
     * @return Collection<string, Service>
     */
    private function seedServices(): Collection
    {
        $catalog = [
            ['code' => 'SRV-EXAM', 'name' => 'كشف باطنة عام', 'category' => ServiceCategory::Consultation, 'default_price' => 350.00],
            ['code' => 'SRV-FOLLOW', 'name' => 'إعادة كشف', 'category' => ServiceCategory::FollowUp, 'default_price' => 150.00],
            ['code' => 'SRV-ECG', 'name' => 'رسم قلب ECG', 'category' => ServiceCategory::Procedure, 'default_price' => 180.00],
            ['code' => 'SRV-SONAR', 'name' => 'سونار بطن وحوض', 'category' => ServiceCategory::Procedure, 'default_price' => 280.00],
            ['code' => 'SRV-HBA1C', 'name' => 'قياس سكر تراكمي فوري', 'category' => ServiceCategory::Lab, 'default_price' => 120.00],
            ['code' => 'SRV-NEB', 'name' => 'جلسة استنشاق / بخار', 'category' => ServiceCategory::Procedure, 'default_price' => 80.00],
            ['code' => 'SRV-CHRONIC', 'name' => 'متابعة ضغط وسكري', 'category' => ServiceCategory::FollowUp, 'default_price' => 180.00],
            ['code' => 'SRV-URGENT', 'name' => 'استشارة طارئة', 'category' => ServiceCategory::Consultation, 'default_price' => 250.00],
        ];

        $result = collect();

        foreach ($catalog as $row) {
            $service = Service::updateOrCreate(
                ['code' => $row['code']],
                array_merge($row, ['is_active' => true])
            );
            $result->put($service->code, $service);
        }

        return $result;
    }

    private function seedMedicines(): void
    {
        $medicines = [
            ['trade_name' => 'Panadol Extra', 'active_ingredient' => 'Paracetamol 500mg + Caffeine 65mg', 'dosage_form' => 'قرص', 'default_dosage' => 'قرصان عند اللزوم', 'default_instructions' => 'بعد الأكل كل 8 ساعات'],
            ['trade_name' => 'Augmentin 1g', 'active_ingredient' => 'Amoxicillin 875mg + Clavulanic Acid 125mg', 'dosage_form' => 'قرص', 'default_dosage' => 'قرص واحد', 'default_instructions' => 'كل 12 ساعة مع بداية الأكل'],
            ['trade_name' => 'Concor 5mg', 'active_ingredient' => 'Bisoprolol Fumarate', 'dosage_form' => 'قرص', 'default_dosage' => 'قرص واحد', 'default_instructions' => 'مرة صباحاً بعد الإفطار بانتظام'],
            ['trade_name' => 'Glucophage 1000mg', 'active_ingredient' => 'Metformin Hydrochloride', 'dosage_form' => 'قرص', 'default_dosage' => 'قرص واحد', 'default_instructions' => 'وسط أو بعد وجبة الغداء والعشاء'],
            ['trade_name' => 'Controloc 40mg', 'active_ingredient' => 'Pantoprazole', 'dosage_form' => 'قرص', 'default_dosage' => 'قرص واحد', 'default_instructions' => 'قبل الإفطار بنصف ساعة'],
            ['trade_name' => 'Cataflam 50mg', 'active_ingredient' => 'Diclofenac Potassium', 'dosage_form' => 'قرص', 'default_dosage' => 'قرص واحد', 'default_instructions' => 'بعد الأكل عند اللزوم'],
            ['trade_name' => 'Zyrtec 10mg', 'active_ingredient' => 'Cetirizine Dihydrochloride', 'dosage_form' => 'قرص', 'default_dosage' => 'قرص واحد', 'default_instructions' => 'مرة مساءً قبل النوم'],
            ['trade_name' => 'Amaryl 2mg', 'active_ingredient' => 'Glimepiride', 'dosage_form' => 'قرص', 'default_dosage' => 'قرص واحد', 'default_instructions' => 'قبل الإفطار مباشرة'],
            ['trade_name' => 'Lipitor 20mg', 'active_ingredient' => 'Atorvastatin', 'dosage_form' => 'قرص', 'default_dosage' => 'قرص واحد', 'default_instructions' => 'مرة واحدة مساءً'],
            ['trade_name' => 'Nexium 40mg', 'active_ingredient' => 'Esomeprazole', 'dosage_form' => 'قرص', 'default_dosage' => 'قرص واحد', 'default_instructions' => 'قبل الإفطار بـ 30 دقيقة'],
            ['trade_name' => 'Flagyl 500mg', 'active_ingredient' => 'Metronidazole', 'dosage_form' => 'قرص', 'default_dosage' => 'قرص واحد', 'default_instructions' => 'بعد الأكل كل 8 ساعات'],
            ['trade_name' => 'Voltaren 75mg/3ml', 'active_ingredient' => 'Diclofenac Sodium', 'dosage_form' => 'حقن عضل', 'default_dosage' => 'أمبول عضل', 'default_instructions' => 'حقن عضل عميق عند اللزوم'],
            ['trade_name' => 'Motilium 10mg', 'active_ingredient' => 'Domperidone', 'dosage_form' => 'قرص', 'default_dosage' => 'قرص واحد', 'default_instructions' => 'قبل الأكل بربع ساعة'],
            ['trade_name' => 'Congestal', 'active_ingredient' => 'Paracetamol + Pseudoephedrine + Chlorpheniramine', 'dosage_form' => 'قرص', 'default_dosage' => 'قرص واحد', 'default_instructions' => 'بعد الأكل كل 8 ساعات'],
            ['trade_name' => 'Alphintern', 'active_ingredient' => 'Chymotrypsin + Trypsin', 'dosage_form' => 'قرص', 'default_dosage' => 'قرصان', 'default_instructions' => 'قبل الأكل بساعة 3 مرات يومياً'],
            ['trade_name' => 'Aspocid 75mg', 'active_ingredient' => 'Acetylsalicylic Acid', 'dosage_form' => 'قرص مضغ', 'default_dosage' => 'قرص واحد', 'default_instructions' => 'بعد الغداء يومياً'],
            ['trade_name' => 'Euthyrox 50mcg', 'active_ingredient' => 'Levothyroxine Sodium', 'dosage_form' => 'قرص', 'default_dosage' => 'قرص واحد', 'default_instructions' => 'على الريق قبل الإفطار بنصف ساعة'],
            ['trade_name' => 'Ventolin Inhaler', 'active_ingredient' => 'Salbutamol 100mcg', 'dosage_form' => 'بخاخ', 'default_dosage' => 'بختان', 'default_instructions' => 'عند ضيق التنفس أو قبل المجهود'],
            ['trade_name' => 'Janumet 50/1000mg', 'active_ingredient' => 'Sitagliptin + Metformin', 'dosage_form' => 'قرص', 'default_dosage' => 'قرص واحد', 'default_instructions' => 'مرتين يومياً مع الوجبات'],
            ['trade_name' => 'Exforge 5/160mg', 'active_ingredient' => 'Amlodipine + Valsartan', 'dosage_form' => 'قرص', 'default_dosage' => 'قرص واحد', 'default_instructions' => 'مرة واحدة يومياً في موعد ثابت'],
            ['trade_name' => 'Colona', 'active_ingredient' => 'Sulpiride + Mebeverine', 'dosage_form' => 'قرص', 'default_dosage' => 'قرص واحد', 'default_instructions' => 'قبل الأكل بـ 20 دقيقة 3 مرات يومياً'],
            ['trade_name' => 'Spasmo-Digestin', 'active_ingredient' => 'Digestive Enzymes + Simethicone', 'dosage_form' => 'قرص', 'default_dosage' => 'قرص واحد', 'default_instructions' => 'وسط الأكل 3 مرات يومياً'],
            ['trade_name' => 'Zithromax 500mg', 'active_ingredient' => 'Azithromycin', 'dosage_form' => 'كبسولة', 'default_dosage' => 'قرص واحد', 'default_instructions' => 'مرة واحدة يومياً لمدة 3 أيام'],
            ['trade_name' => 'Oplex Syrup', 'active_ingredient' => 'Oxomemazine + Guaifenesin + Paracetamol', 'dosage_form' => 'شراب', 'default_dosage' => 'ملعقة كبيرة', 'default_instructions' => '3 مرات يومياً بعد الأكل'],
            ['trade_name' => 'Milga Advance', 'active_ingredient' => 'Benfotiamine + Vitamin B6 + B12', 'dosage_form' => 'قرص', 'default_dosage' => 'قرص واحد', 'default_instructions' => 'مرة واحدة يومياً بعد الغداء'],
        ];

        foreach ($medicines as $medicine) {
            Medicine::updateOrCreate(
                ['trade_name' => $medicine['trade_name']],
                $medicine
            );
        }
    }

    private function seedPrescriptionTemplates(?Admin $doctor): void
    {
        $templates = [
            [
                'name' => 'بروتوكول نزلة برد والتهاب حلق حاد',
                'diagnosis' => 'التهاب حاد بالجهاز التنفسي العلوي والتهاب حلق',
                'clinical_notes' => 'متابعة الحرارة ومراجعة العيادة عند استمرار الأعراض أكثر من 72 ساعة.',
                'default_instructions' => 'راحة تامة، سوائل دافئة بكثرة، وغرغرة بماء دافئ وملح مرتين يومياً.',
                'items' => [
                    ['medicine_name' => 'Panadol Extra', 'dosage' => 'قرصان', 'frequency' => 'كل 8 ساعات عند اللزوم', 'duration' => '5 أيام', 'notes' => 'بعد الأكل', 'sort_order' => 1],
                    ['medicine_name' => 'Congestal', 'dosage' => 'قرص واحد', 'frequency' => 'كل 8 ساعات', 'duration' => '5 أيام', 'notes' => 'بعد الأكل — قد يسبب النعاس', 'sort_order' => 2],
                    ['medicine_name' => 'Zyrtec 10mg', 'dosage' => 'قرص واحد', 'frequency' => 'مرة مساءً', 'duration' => '7 أيام', 'notes' => 'قبل النوم', 'sort_order' => 3],
                ],
            ],
            [
                'name' => 'بروتوكول قرحة والتهاب المعدة',
                'diagnosis' => 'التهاب جدار المعدة وارتجاع حمضي مريئي',
                'clinical_notes' => 'يوصى بتحليل جرثومة المعدة بالبراز في حال تكرار الحموضة.',
                'default_instructions' => 'تجنب الأطعمة الدسمة والحارة والمنبهات وعدم النوم مباشرة بعد الأكل.',
                'items' => [
                    ['medicine_name' => 'Controloc 40mg', 'dosage' => 'قرص واحد', 'frequency' => 'مرة يومياً', 'duration' => '14 يوماً', 'notes' => 'قبل الإفطار بنصف ساعة', 'sort_order' => 1],
                    ['medicine_name' => 'Motilium 10mg', 'dosage' => 'قرص واحد', 'frequency' => '3 مرات يومياً', 'duration' => '7 أيام', 'notes' => 'قبل الوجبات بربع ساعة', 'sort_order' => 2],
                    ['medicine_name' => 'Gaviscon Advance', 'dosage' => '10 مل', 'frequency' => '3 مرات يومياً', 'duration' => '10 أيام', 'notes' => 'بعد الأكل وقبل النوم', 'sort_order' => 3],
                ],
            ],
            [
                'name' => 'بروتوكول ضبط ضغط الدم المرتفع',
                'diagnosis' => 'ارتفاع أولي في ضغط الدم الشرياني',
                'clinical_notes' => 'تسجيل قياسات الضغط صباحاً ومساءً لمدة أسبوعين وإحضار الجدول بالمتابعة.',
                'default_instructions' => 'تقليل الملح والمخللات، المشي 30 دقيقة يومياً، والالتزام بمواعيد الدواء.',
                'items' => [
                    ['medicine_name' => 'Concor 5mg', 'dosage' => 'قرص واحد', 'frequency' => 'مرة صباحاً', 'duration' => '30 يوماً', 'notes' => 'بعد الإفطار يومياً', 'sort_order' => 1],
                    ['medicine_name' => 'Exforge 5/160mg', 'dosage' => 'قرص واحد', 'frequency' => 'مرة مساءً', 'duration' => '30 يوماً', 'notes' => 'في موعد ثابت يومياً', 'sort_order' => 2],
                    ['medicine_name' => 'Aspocid 75mg', 'dosage' => 'قرص واحد', 'frequency' => 'مرة يومياً', 'duration' => '30 يوماً', 'notes' => 'بعد الغداء', 'sort_order' => 3],
                ],
            ],
            [
                'name' => 'بروتوكول متابعة السكري النوع الثاني',
                'diagnosis' => 'السكري من النوع الثاني — خطة ضبط التراكمي',
                'clinical_notes' => 'إعادة تحليل السكر التراكمي HbA1c ووظائف الكلى بعد 3 أشهر.',
                'default_instructions' => 'تنظيم الوجبات، تقليل السكريات والنشويات البسيطة، ومتابعة سكر صائم وفاطر.',
                'items' => [
                    ['medicine_name' => 'Janumet 50/1000mg', 'dosage' => 'قرص واحد', 'frequency' => 'مرتين يومياً', 'duration' => '30 يوماً', 'notes' => 'مع وجبتي الإفطار والعشاء', 'sort_order' => 1],
                    ['medicine_name' => 'Amaryl 2mg', 'dosage' => 'قرص واحد', 'frequency' => 'مرة صباحاً', 'duration' => '30 يوماً', 'notes' => 'قبل الإفطار مباشرة', 'sort_order' => 2],
                    ['medicine_name' => 'Milga Advance', 'dosage' => 'قرص واحد', 'frequency' => 'مرة يومياً', 'duration' => '30 يوماً', 'notes' => 'بعد الغداء لحماية الأعصاب', 'sort_order' => 3],
                ],
            ],
            [
                'name' => 'بروتوكول التهاب شعبي حاد',
                'diagnosis' => 'التهاب شعبي حاد مع كحة مصحوبة ببلغم',
                'clinical_notes' => 'مراجعة فورية عند حدوث نهجان شديد أو ارتفاع حرارة مستمر.',
                'default_instructions' => 'الابتعاد عن التدخين والأتربة والإكثار من المشروبات الدافئة.',
                'items' => [
                    ['medicine_name' => 'Zithromax 500mg', 'dosage' => 'قرص واحد', 'frequency' => 'مرة يومياً', 'duration' => '3 أيام', 'notes' => 'قبل الأكل بساعة أو بعده بساعتين', 'sort_order' => 1],
                    ['medicine_name' => 'Oplex Syrup', 'dosage' => 'ملعقة كبيرة', 'frequency' => '3 مرات يومياً', 'duration' => '7 أيام', 'notes' => 'بعد الأكل', 'sort_order' => 2],
                    ['medicine_name' => 'Ventolin Inhaler', 'dosage' => 'بختان', 'frequency' => 'كل 8 ساعات عند اللزوم', 'duration' => '7 أيام', 'notes' => 'عند ضيق التنفس', 'sort_order' => 3],
                ],
            ],
            [
                'name' => 'بروتوكول القولون العصبي وتقلصات المعدة',
                'diagnosis' => 'متلازمة القولون العصبي مع انتفاخ وتقلصات',
                'clinical_notes' => 'تقييم الحالة النفسية والنظام الغذائي في زيارة المتابعة.',
                'default_instructions' => 'تجنب البقوليات والمشروبات الغازية وتقسيم الطعام لوجبات صغيرة منتظمة.',
                'items' => [
                    ['medicine_name' => 'Colona', 'dosage' => 'قرص واحد', 'frequency' => '3 مرات يومياً', 'duration' => '14 يوماً', 'notes' => 'قبل الأكل بـ 20 دقيقة', 'sort_order' => 1],
                    ['medicine_name' => 'Spasmo-Digestin', 'dosage' => 'قرص واحد', 'frequency' => '3 مرات يومياً', 'duration' => '14 يوماً', 'notes' => 'وسط الأكل', 'sort_order' => 2],
                    ['medicine_name' => 'Nexium 40mg', 'dosage' => 'قرص واحد', 'frequency' => 'مرة صباحاً', 'duration' => '14 يوماً', 'notes' => 'قبل الإفطار بنصف ساعة', 'sort_order' => 3],
                ],
            ],
        ];

        foreach ($templates as $templateData) {
            $items = $templateData['items'];
            unset($templateData['items']);

            $template = PrescriptionTemplate::updateOrCreate(
                ['name' => $templateData['name']],
                array_merge($templateData, [
                    'created_by' => $doctor?->id,
                    'is_active' => true,
                ])
            );

            $template->items()->delete();
            $template->items()->createMany($items);
        }
    }

    /**
     * Generates 120 realistic Egyptian patients (25 with critical clinical alerts, 40 with chronic diseases).
     *
     * @return Collection<int, Patient>
     */
    private function seedPatients(): Collection
    {
        $maleFirst = ['محمد', 'أحمد', 'محمود', 'إبراهيم', 'عادل', 'حسام', 'طارق', 'يوسف', 'كريم', 'مصطفى', 'عمر', 'خالد', 'عمرو', 'شريف', 'السيد', 'زياد', 'باسم', 'وليد', 'تامر', 'هاني'];
        $femaleFirst = ['سارة', 'نورهان', 'إيمان', 'هدير', 'فاطمة', 'منى', 'نادية', 'مريم', 'ياسمين', 'آية', 'دعاء', 'سلمى', 'هبة', 'رنا', 'زينب', 'ملك', 'أسماء', 'شيماء', 'رحاب', 'نجلاء'];
        $middleNames = ['عبد الرحمن', 'محمود', 'حسن', 'طارق', 'سعيد', 'خالد', 'فتحي', 'مصطفى', 'نبيل', 'كمال', 'علاء', 'شريف', 'جمال', 'وليد', 'أشرف', 'سمير', 'مجدي', 'تامر', 'عصام', 'صبحي'];
        $lastNames = ['السيد', 'الشناوي', 'الدسوقي', 'الغندور', 'العزبي', 'المنياوي', 'البلتاجي', 'الجمال', 'الشربيني', 'الشرقاوي', 'الطنطاوي', 'الصاوي', 'المتولي', 'الخولي', 'البنا', 'العطار', 'المغازي', 'السباعي', 'الهواري', 'النجار'];

        $allergyPresets = [
            ['allergies' => ['بنسلين', 'أموكسيسيلين'], 'alert' => 'حساسية شديدة من البنسلين ومشتقاته — استخدام الماكروليد بديلاً.'],
            ['allergies' => ['سلفا'], 'alert' => 'حساسية موثقة لمركبات السلفا — يُمنع وصف السلفوناميدات.'],
            ['allergies' => ['أسبرين', 'مضادات الالتهاب غير الستيرويدية'], 'alert' => 'حساسية مسكنات NSAIDs وأسبرين — ممنوع الكاتافلام والفولتارين.'],
            ['allergies' => ['بنسلين', 'سيفالوسبورين'], 'alert' => 'حساسية حادة لبيتا لاكتام مع طفح جلدي سابق.'],
            ['allergies' => ['ديكلوفيناك'], 'alert' => 'قصور كلوي مزمن (المرحلة الثالثة) — تجنب المسكنات وتعديل الجرعات.'],
            ['allergies' => ['بنسلين'], 'alert' => 'قصور كبدي مزمن مستقر — مراعاة جرعات الباراسيتامول.'],
        ];

        $chronicPresets = [
            ['السكري من النوع الثاني', 'ارتفاع ضغط الدم'],
            ['ارتفاع ضغط الدم'],
            ['السكري من النوع الثاني'],
            ['قصور الغدة الدرقية'],
            ['الربو الشعبي'],
            ['قصور الشريان التاجي', 'ارتفاع الكوليسترول'],
            ['السكري من النوع الثاني', 'قصور الغدة الدرقية'],
            ['ارتفاع ضغط الدم', 'قصور كلوي مزمن'],
        ];

        $bloodGroups = BloodGroup::cases();
        $prefixes = ['010', '011', '012', '015'];
        $year = Carbon::now(self::TZ)->year;

        $patients = collect();

        for ($i = 0; $i < 120; $i++) {
            $isFemale = $i % 2 === 1;
            $first = $isFemale
                ? $femaleFirst[intdiv($i, 2) % count($femaleFirst)]
                : $maleFirst[intdiv($i, 2) % count($maleFirst)];
            $middle = $middleNames[($i * 3 + 1) % count($middleNames)];
            $last = $lastNames[($i * 5 + 2) % count($lastNames)];
            $fullName = "{$first} {$middle} {$last}";

            $prefix = $prefixes[$i % count($prefixes)];
            $phone = $prefix.'100'.str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT);

            // Diverse ages: children, young adults, middle-aged, seniors
            $ageYears = match (true) {
                $i < 40 => 38 + ($i % 34), // older/chronic cohort
                $i % 9 === 0 => 7 + ($i % 10), // children
                default => 21 + ($i % 45),
            };
            $birthDate = Carbon::today(self::TZ)->subYears($ageYears)->subDays(($i * 17) % 300)->toDateString();

            $hasCriticalAlert = $i < 25;
            $hasChronic = $i < 40;
            $isPregnant = $isFemale && $i < 25 && ($i % 4 === 1);

            $allergies = null;
            $alertNote = null;
            if ($hasCriticalAlert) {
                $preset = $allergyPresets[$i % count($allergyPresets)];
                $allergies = $preset['allergies'];
                $alertNote = $isPregnant
                    ? 'المريضة في فترة حمل/رضاعة مع '.$preset['alert']
                    : $preset['alert'];
            }

            $chronic = $hasChronic ? $chronicPresets[$i % count($chronicPresets)] : null;
            $bloodGroup = $bloodGroups[$i % count($bloodGroups)];

            $existing = Patient::where('phone', $phone)->first();
            $code = $existing?->code ?? ('PAT-'.$year.'-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT));

            $patient = Patient::updateOrCreate(
                ['phone' => $phone],
                [
                    'code' => $code,
                    'name' => $fullName,
                    'gender' => $isFemale ? Gender::Female : Gender::Male,
                    'birth_date' => $birthDate,
                    'blood_group' => $bloodGroup,
                    'blood_type' => $bloodGroup->value,
                    'drug_allergies' => $allergies,
                    'chronic_diseases' => $chronic,
                    'clinical_alert_notes' => $alertNote,
                    'is_pregnant_or_lactating' => $isPregnant,
                    'notes' => $hasChronic ? 'حالة متابعة دورية منتظمة في العيادة.' : null,
                ]
            );

            $patients->push($patient);
        }

        return $patients;
    }

    /**
     * Seeds 8 chronological vitals readings for each of the 40 chronic patients (= 320 vitals records).
     *
     * @param  Collection<int, Patient>  $patients
     */
    private function seedPatientVitalsHistory(Collection $patients, ?Admin $doctor, Carbon $now): void
    {
        $chronicPatients = $patients->take(40)->values();
        $dayOffsets = [34, 29, 24, 19, 14, 10, 5, 1];

        foreach ($chronicPatients as $idx => $patient) {
            $baseSystolic = 152 - ($idx % 4) * 5;
            $baseDiastolic = 94 - ($idx % 4) * 3;
            $baseWeight = 88.0 - ($idx % 5) * 4.0;
            $baseSugar = 205 - ($idx % 4) * 18;

            foreach ($dayOffsets as $step => $daysAgo) {
                $recordedAt = $now->copy()->subDays($daysAgo)->setTime(17, ($idx % 4) * 10, 0);

                PatientVitals::firstOrCreate(
                    [
                        'patient_id' => $patient->id,
                        'recorded_at' => $recordedAt,
                    ],
                    [
                        'blood_pressure_systolic' => max(116, $baseSystolic - ($step * 3)),
                        'blood_pressure_diastolic' => max(74, $baseDiastolic - ($step * 2)),
                        'heart_rate' => 74 + (($idx + $step) % 5) * 2,
                        'temperature' => round(36.7 + (($idx + $step) % 3) * 0.2, 1),
                        'weight_kg' => round(max(55.0, $baseWeight - ($step * 0.45)), 2),
                        'blood_sugar' => max(102, $baseSugar - ($step * 10)),
                        'oxygen_saturation' => 96 + (($idx + $step) % 4),
                        'recorded_by' => $doctor?->id,
                    ]
                );
            }
        }
    }

    /**
     * Seeds 45 private PDF medical attachments (15 abnormal) in storage/app/private/medical-attachments/.
     *
     * @param  Collection<int, Patient>  $patients
     */
    private function seedMedicalAttachments(Collection $patients, ?Admin $doctor, Carbon $today): void
    {
        $templates = [
            ['type' => MedicalAttachmentType::LabTest, 'title' => 'تحليل سكر تراكمي HbA1c', 'lab' => 'معمل المختبر — المنصورة', 'abnormal_summary' => 'HbA1c = 8.6% (مرتفع — يستدعي تعديل خطة علاج السكري)', 'normal_summary' => 'HbA1c = 6.2% (ضبط ممتاز لمستوى السكر)'],
            ['type' => MedicalAttachmentType::LabTest, 'title' => 'صورة دم كاملة CBC', 'lab' => 'معمل البرج', 'abnormal_summary' => 'الهيموجلوبين 9.9 g/dL (أنيميا نقص حديد متوسطة)', 'normal_summary' => 'الهيموجلوبين 13.8 g/dL وجميع المؤشرات طبيعية'],
            ['type' => MedicalAttachmentType::LabTest, 'title' => 'وظائف كلى Creatinine & Urea', 'lab' => 'معمل ألفا', 'abnormal_summary' => 'Creatinine = 2.2 mg/dL, eGFR = 36 (قصور كلوي مزمن)', 'normal_summary' => 'وظائف الكلى ضمن المعدل الطبيعي'],
            ['type' => MedicalAttachmentType::LabTest, 'title' => 'وظائف كبد كاملة ALT & AST', 'lab' => 'معمل رويال لاب', 'abnormal_summary' => 'ALT = 94 U/L (ارتفاع إنزيمات الكبد — كبد دهني)', 'normal_summary' => 'إنزيمات الكبد طبيعية بالكامل'],
            ['type' => MedicalAttachmentType::LabTest, 'title' => 'وظائف الغدة الدرقية TSH & FT4', 'lab' => 'معمل المختبر', 'abnormal_summary' => 'TSH = 6.4 mIU/L (قصور غدة يحتاج زيادة جرعة الثيروكسين)', 'normal_summary' => 'TSH = 2.1 mIU/L (مستوى مثالي مع الجرعة الحالية)'],
            ['type' => MedicalAttachmentType::Radiology, 'title' => 'سونار على البطن والحوض', 'lab' => 'مركز المنصورة للأشعة', 'abnormal_summary' => 'تضخم دهني متوسط بالكبد وحصوة مرارية صغيرة 6 مم', 'normal_summary' => 'فحص طبيعي للكبد والكليتين والمرارة دون ارتشاحات'],
            ['type' => MedicalAttachmentType::Radiology, 'title' => 'أشعة عادية على الصدر Chest X-Ray', 'lab' => 'مركز النيل للأشعة', 'abnormal_summary' => 'التهاب شعبي رئوي خفيف بالفص السفلي الأيمن', 'normal_summary' => 'رئتان سليمتان دون ارتشاحات أو تضخم بالقلب'],
            ['type' => MedicalAttachmentType::Radiology, 'title' => 'رسم قلب كهربائي ECG', 'lab' => 'عيادة د. أحمد المنصوري', 'abnormal_summary' => 'تغيرات طفيفة بموجة ST تستدعي متابعة إيكو للقلب', 'normal_summary' => 'إيقاع جيبي منتظم بدون علامات قصور حاد'],
            ['type' => MedicalAttachmentType::MedicalReport, 'title' => 'تقرير متابعة ضغط الدم 24 ساعة', 'lab' => 'مستشفى المنصورة التخصصي', 'abnormal_summary' => 'متوسط الضغط 154/96 — يحتاج إضافة دواء ثانٍ للضغط', 'normal_summary' => 'متوسط الضغط النهاري 128/82 — استجابة ممتازة للعلاج'],
        ];

        $disk = Storage::disk('local');

        for ($i = 0; $i < 45; $i++) {
            /** @var Patient $patient */
            $patient = $patients[$i % 35];
            $spec = $templates[$i % count($templates)];
            $isAbnormal = $i < 15; // exactly 15 abnormal attachments
            $fileName = 'lab-report-'.($i + 1).'.pdf';
            $filePath = "medical-attachments/{$patient->id}/{$fileName}";

            if (! $disk->exists($filePath)) {
                $pdfContent = $this->buildMinimalPdf('Dr.Code Medical Attachment #'.($i + 1)." - {$patient->code}");
                $disk->put($filePath, $pdfContent);
                $fileSize = strlen($pdfContent);
            } else {
                $fileSize = (int) $disk->size($filePath);
            }

            MedicalAttachment::updateOrCreate(
                [
                    'patient_id' => $patient->id,
                    'file_path' => $filePath,
                ],
                [
                    'type' => $spec['type'],
                    'title' => $spec['title'],
                    'test_date' => $today->copy()->subDays(($i % 30) + 1)->toDateString(),
                    'lab_or_center_name' => $spec['lab'],
                    'result_summary' => $isAbnormal ? $spec['abnormal_summary'] : $spec['normal_summary'],
                    'is_abnormal' => $isAbnormal,
                    'file_name' => $fileName,
                    'mime_type' => 'application/pdf',
                    'file_size' => $fileSize,
                    'uploaded_by' => $doctor?->id,
                ]
            );
        }
    }

    /**
     * Seeds 230 past appointments (30 days), 18 live appointments for today (Cairo TZ), and 25 upcoming appointments.
     *
     * @param  Collection<int, Patient>  $patients
     * @return array{0: Collection<int, Appointment>, 1: Collection<int, Appointment>}
     */
    private function seedAppointmentsAndConsultations(
        Collection $patients,
        ?Admin $doctor,
        Carbon $today,
        Carbon $now,
    ): array {
        $clinicalScenarios = [
            ['complaint' => 'ارتفاع ضغط الدم وصداع نصفي صباحي', 'diagnosis' => 'ارتفاع أولي في ضغط الدم الشرياني', 'advice' => 'تقليل الملح والالتزام بالجرعة اليومية', 'meds' => [['Concor 5mg', 'قرص واحد', 'مرة صباحاً', '30 يوماً', 'بعد الإفطار'], ['Exforge 5/160mg', 'قرص واحد', 'مرة مساءً', '30 يوماً', 'في موعد ثابت'], ['Aspocid 75mg', 'قرص واحد', 'مرة يومياً', '30 يوماً', 'بعد الغداء']]],
            ['complaint' => 'حرقان بالمعدة وحموضة متكررة بعد الأكل', 'diagnosis' => 'التهاب جدار المعدة وارتجاع مريئي', 'advice' => 'تجنب الدسم والمنبهات قبل النوم بساعتين', 'meds' => [['Controloc 40mg', 'قرص واحد', 'مرة صباحاً', '14 يوماً', 'قبل الإفطار بنصف ساعة'], ['Motilium 10mg', 'قرص واحد', '3 مرات يومياً', '7 أيام', 'قبل الأكل بربع ساعة']]],
            ['complaint' => 'كحة جافة وارتفاع طفيف بدرجة الحرارة وإرهاق', 'diagnosis' => 'التهاب حاد بالجهاز التنفسي العلوي', 'advice' => 'سوائل دافئة وراحة تامة 3 أيام', 'meds' => [['Panadol Extra', 'قرصان', 'كل 8 ساعات', '5 أيام', 'بعد الأكل'], ['Congestal', 'قرص واحد', 'كل 8 ساعات', '5 أيام', 'بعد الأكل'], ['Zyrtec 10mg', 'قرص واحد', 'مرة مساءً', '7 أيام', 'قبل النوم']]],
            ['complaint' => 'متابعة السكر التراكمي وتنميل بالأطراف', 'diagnosis' => 'السكري من النوع الثاني — خطة ضبط التراكمي', 'advice' => 'تنظيم الوجبات والمشي اليومي 30 دقيقة', 'meds' => [['Janumet 50/1000mg', 'قرص واحد', 'مرتين يومياً', '30 يوماً', 'مع الوجبات'], ['Amaryl 2mg', 'قرص واحد', 'مرة صباحاً', '30 يوماً', 'قبل الإفطار'], ['Milga Advance', 'قرص واحد', 'مرة يومياً', '30 يوماً', 'بعد الغداء']]],
            ['complaint' => 'تقلصات بالبطن وانتفاخ مزمن', 'diagnosis' => 'متلازمة القولون العصبي', 'advice' => 'تجنب البقوليات والمشروبات الغازية', 'meds' => [['Colona', 'قرص واحد', '3 مرات يومياً', '14 يوماً', 'قبل الأكل بـ 20 دقيقة'], ['Spasmo-Digestin', 'قرص واحد', '3 مرات يومياً', '14 يوماً', 'وسط الأكل'], ['Nexium 40mg', 'قرص واحد', 'مرة صباحاً', '14 يوماً', 'قبل الإفطار']]],
            ['complaint' => 'خمول وإرهاق عام وزيادة بالوزن', 'diagnosis' => 'متابعة قصور الغدة الدرقية', 'advice' => 'تحليل TSH بعد 6 أسابيع', 'meds' => [['Euthyrox 50mcg', 'قرص واحد', 'مرة صباحاً', '30 يوماً', 'على الريق قبل الإفطار بنصف ساعة'], ['Lipitor 20mg', 'قرص واحد', 'مرة مساءً', '30 يوماً', 'بعد العشاء']]],
            ['complaint' => 'كحة مصحوبة ببلغم وضيق تنفس خفيف', 'diagnosis' => 'التهاب شعبي حاد', 'advice' => 'تجنب الأتربة والتدخين والإكثار من السوائل الدافئة', 'meds' => [['Zithromax 500mg', 'قرص واحد', 'مرة يومياً', '3 أيام', 'قبل الأكل بساعة'], ['Oplex Syrup', 'ملعقة كبيرة', '3 مرات يومياً', '7 أيام', 'بعد الأكل'], ['Ventolin Inhaler', 'بختان', 'عند اللزوم', '7 أيام', 'عند ضيق التنفس']]],
        ];

        $pastAppointments = collect();
        $patientCursor = 0;

        // 1. Last 30 days: 7 to 9 appointments/day = 230 total (~85% completed, ~10% no_show, ~5% cancelled)
        for ($daysAgo = 30; $daysAgo >= 1; $daysAgo--) {
            $date = $today->copy()->subDays($daysAgo);
            $dailyCount = match ($daysAgo % 3) {
                0 => 9,
                1 => 7,
                default => 7,
            };
            // Ensure exact total = 230 (10*9 + 20*7 = 230)

            for ($q = 1; $q <= $dailyCount; $q++) {
                $globalIdx = $pastAppointments->count();
                /** @var Patient $patient */
                $patient = $patients[$patientCursor % $patients->count()];
                $patientCursor++;

                // Distribution per 20 items: 17 completed (85%), 2 no_show (10%), 1 cancelled (5%)
                $mod20 = $globalIdx % 20;
                $status = match (true) {
                    $mod20 === 19 => AppointmentStatus::Cancelled,
                    $mod20 === 17 || $mod20 === 18 => AppointmentStatus::NoShow,
                    default => AppointmentStatus::Completed,
                };

                $type = match ($q % 5) {
                    0 => AppointmentType::Consultation,
                    4 => AppointmentType::FollowUp,
                    default => AppointmentType::Examination,
                };

                $visitTime = $date->copy()->setTime(16 + (int) floor($q / 2), ($q % 2) * 25);

                $appointment = Appointment::updateOrCreate(
                    [
                        'appointment_date' => $date->toDateString(),
                        'queue_number' => $q,
                    ],
                    [
                        'patient_id' => $patient->id,
                        'doctor_id' => $doctor?->id,
                        'type' => $type,
                        'status' => $status,
                        'source' => $q % 3 === 0 ? AppointmentSource::Online : AppointmentSource::Reception,
                        'is_emergency' => false,
                        'fee' => $type->defaultFee(),
                        'is_paid' => $status === AppointmentStatus::Completed,
                        'notes' => $clinicalScenarios[$globalIdx % count($clinicalScenarios)]['complaint'],
                        'created_at' => $visitTime,
                        'updated_at' => $visitTime,
                    ]
                );

                if ($status === AppointmentStatus::Completed) {
                    $this->createConsultationWithPrescription(
                        $appointment,
                        $clinicalScenarios[$globalIdx % count($clinicalScenarios)],
                        $visitTime
                    );
                }

                $pastAppointments->push($appointment);
            }
        }

        // 2. Today (Africa/Cairo) — 18 live appointments for Waiting Room TV & Queue!
        $todayAppointments = collect();
        $todayStr = $today->toDateString();

        // Queues 1..6: Completed
        for ($q = 1; $q <= 6; $q++) {
            $patient = $patients[40 + $q];
            $type = $q % 3 === 0 ? AppointmentType::FollowUp : AppointmentType::Examination;
            $visitTime = $now->copy()->subMinutes(120 - ($q * 15));

            $appt = Appointment::updateOrCreate(
                ['appointment_date' => $todayStr, 'queue_number' => $q],
                [
                    'patient_id' => $patient->id,
                    'doctor_id' => $doctor?->id,
                    'type' => $type,
                    'status' => AppointmentStatus::Completed,
                    'source' => $q % 2 === 0 ? AppointmentSource::Online : AppointmentSource::Reception,
                    'is_emergency' => false,
                    'fee' => $type->defaultFee(),
                    'is_paid' => true,
                    'notes' => $clinicalScenarios[$q % count($clinicalScenarios)]['complaint'],
                ]
            );
            $this->createConsultationWithPrescription($appt, $clinicalScenarios[$q % count($clinicalScenarios)], $visitTime);
            $todayAppointments->push($appt);
        }

        // Queue 7: In Consultation NOW — Patient #0 has critical penicillin allergy alert!
        $inConsultPatient = $patients[0];
        $inConsultAppt = Appointment::updateOrCreate(
            ['appointment_date' => $todayStr, 'queue_number' => 7],
            [
                'patient_id' => $inConsultPatient->id,
                'doctor_id' => $doctor?->id,
                'type' => AppointmentType::Examination,
                'status' => AppointmentStatus::InConsultation,
                'source' => AppointmentSource::Reception,
                'is_emergency' => false,
                'fee' => AppointmentType::Examination->defaultFee(),
                'is_paid' => true,
                'notes' => 'متابعة السكر التراكمي والضغط — تنبيه حساسية بنسلين',
            ]
        );
        Consultation::updateOrCreate(
            ['appointment_id' => $inConsultAppt->id],
            [
                'patient_id' => $inConsultPatient->id,
                'vitals' => [
                    'blood_pressure' => '138/86',
                    'pulse' => 80,
                    'temperature' => 37.0,
                    'weight' => 84.5,
                    'blood_sugar' => 158,
                    'oxygen_saturation' => 98,
                ],
                'chief_complaint' => 'متابعة السكر التراكمي المرتفع وشعور بإرهاق عام',
                'diagnosis' => 'السكري من النوع الثاني — يحتاج تعديل الجرعة',
                'internal_notes' => 'تجنب البنسلين ومشتقاته تماماً نظراً للحساسية الشديدة الموثقة.',
            ]
        );
        $todayAppointments->push($inConsultAppt);

        // Queues 8..16: 9 Waiting patients in the waiting room (2 emergencies at #10 and #14!)
        for ($i = 0; $i < 9; $i++) {
            $q = 8 + $i;
            $patient = $patients[50 + $i];
            $isEmergency = in_array($q, [10, 14], true);
            $type = $isEmergency
                ? AppointmentType::Consultation
                : ($i % 3 === 0 ? AppointmentType::FollowUp : AppointmentType::Examination);

            $appt = Appointment::updateOrCreate(
                ['appointment_date' => $todayStr, 'queue_number' => $q],
                [
                    'patient_id' => $patient->id,
                    'doctor_id' => $doctor?->id,
                    'type' => $type,
                    'status' => AppointmentStatus::Waiting,
                    'source' => $i % 2 === 0 ? AppointmentSource::Online : AppointmentSource::Reception,
                    'is_emergency' => $isEmergency,
                    'fee' => $type->defaultFee(),
                    'is_paid' => $i < 5,
                    'notes' => $isEmergency ? 'حالة طارئة — أولوية قصوى للدخول' : 'حجز كشف اليوم',
                ]
            );
            $todayAppointments->push($appt);
        }

        // Queue 17: NoShow, Queue 18: Cancelled
        $todayAppointments->push(Appointment::updateOrCreate(
            ['appointment_date' => $todayStr, 'queue_number' => 17],
            [
                'patient_id' => $patients[65]->id,
                'doctor_id' => $doctor?->id,
                'type' => AppointmentType::Examination,
                'status' => AppointmentStatus::NoShow,
                'source' => AppointmentSource::Online,
                'is_emergency' => false,
                'fee' => AppointmentType::Examination->defaultFee(),
                'is_paid' => false,
                'notes' => 'لم يحضر المريض في الموعد المحدد',
            ]
        ));

        $todayAppointments->push(Appointment::updateOrCreate(
            ['appointment_date' => $todayStr, 'queue_number' => 18],
            [
                'patient_id' => $patients[66]->id,
                'doctor_id' => $doctor?->id,
                'type' => AppointmentType::FollowUp,
                'status' => AppointmentStatus::Cancelled,
                'source' => AppointmentSource::Online,
                'is_emergency' => false,
                'fee' => AppointmentType::FollowUp->defaultFee(),
                'is_paid' => false,
                'notes' => 'تم الإلغاء بناءً على طلب المريض',
            ]
        ));

        // 3. Next 7 days: 25 upcoming booked appointments (skipping Fridays)
        $upcomingDays = collect();
        $cursor = $today->copy()->addDay();
        while ($upcomingDays->count() < 6) {
            if (! $cursor->isFriday()) {
                $upcomingDays->push($cursor->copy());
            }
            $cursor->addDay();
        }

        $dayQueueMap = [];
        for ($i = 0; $i < 25; $i++) {
            /** @var Carbon $targetDay */
            $targetDay = $upcomingDays[$i % $upcomingDays->count()];
            $dayKey = $targetDay->toDateString();
            $dayQueueMap[$dayKey] = ($dayQueueMap[$dayKey] ?? 0) + 1;

            $patient = $patients[70 + ($i % 45)];
            $type = $i % 3 === 0 ? AppointmentType::FollowUp : AppointmentType::Examination;

            Appointment::updateOrCreate(
                [
                    'appointment_date' => $dayKey,
                    'queue_number' => $dayQueueMap[$dayKey],
                ],
                [
                    'patient_id' => $patient->id,
                    'doctor_id' => $doctor?->id,
                    'type' => $type,
                    'status' => AppointmentStatus::Booked,
                    'source' => $i % 2 === 0 ? AppointmentSource::Online : AppointmentSource::Reception,
                    'is_emergency' => false,
                    'fee' => $type->defaultFee(),
                    'is_paid' => false,
                    'notes' => 'حجز مسبق خلال الأسبوع القادم',
                ]
            );
        }

        return [$pastAppointments, $todayAppointments];
    }

    /**
     * @param  array{complaint: string, diagnosis: string, advice: string, meds: array<int, array<int, string>>}  $scenario
     */
    private function createConsultationWithPrescription(Appointment $appointment, array $scenario, Carbon $timestamp): void
    {
        $consultation = Consultation::updateOrCreate(
            ['appointment_id' => $appointment->id],
            [
                'patient_id' => $appointment->patient_id,
                'vitals' => [
                    'blood_pressure' => '126/82',
                    'pulse' => 76,
                    'temperature' => 36.9,
                    'weight' => 75,
                ],
                'chief_complaint' => $scenario['complaint'],
                'diagnosis' => $scenario['diagnosis'],
                'internal_notes' => 'متابعة الحالة بعد أسبوعين عند اللزوم.',
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]
        );

        $prescription = Prescription::updateOrCreate(
            ['consultation_id' => $consultation->id],
            [
                'patient_id' => $appointment->patient_id,
                'general_advice' => $scenario['advice'],
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]
        );

        if ($prescription->items()->count() === 0) {
            foreach ($scenario['meds'] as $med) {
                $prescription->items()->create([
                    'medicine_name' => $med[0],
                    'dosage' => $med[1],
                    'frequency' => $med[2],
                    'duration' => $med[3],
                    'instructions' => $med[4],
                ]);
            }
        }
    }

    /**
     * Seeds 30 closed shifts, 1 open shift for today, 245 invoices (225 paid, 15 partial, 5 refunded), and 65 expenses.
     *
     * @param  Collection<int, Patient>  $patients
     * @param  Collection<string, Service>  $services
     * @param  Collection<int, Appointment>  $pastAppointments
     * @param  Collection<int, Appointment>  $todayAppointments
     */
    private function seedFinancialData(
        Collection $patients,
        Collection $services,
        Collection $pastAppointments,
        Collection $todayAppointments,
        ?Admin $receptionist,
        ?Admin $accountant,
        Carbon $today,
        Carbon $now,
    ): void {
        $receptionUserId = $receptionist?->id ?? Admin::firstOrFail()->id;

        // 1. 30 Closed CashShifts (one for each of the past 30 days)
        $closedShiftsByDate = collect();
        for ($daysAgo = 30; $daysAgo >= 1; $daysAgo--) {
            $shiftDay = $today->copy()->subDays($daysAgo);
            $openedAt = $shiftDay->copy()->setTime(15, 45, 0);

            $shift = CashShift::firstOrCreate(
                [
                    'user_id' => $receptionUserId,
                    'opened_at' => $openedAt,
                ],
                [
                    'closed_at' => $shiftDay->copy()->setTime(22, 15, 0),
                    'opening_balance' => 500.00,
                    'expected_cash' => 500.00,
                    'actual_cash' => 500.00,
                    'difference' => 0.00,
                    'status' => CashShiftStatus::Closed,
                    'closing_notes' => 'تسليم الوردية اليومية ومطابقة العهدة.',
                    'verified_by' => $accountant?->id,
                ]
            );
            $closedShiftsByDate->put($shiftDay->toDateString(), $shift);
        }

        // 2. 1 Open CashShift for Today (Africa/Cairo)
        $openShift = CashShift::firstOrCreate(
            [
                'user_id' => $receptionUserId,
                'status' => CashShiftStatus::Open,
            ],
            [
                'opened_at' => $today->copy()->setTime(10, 0, 0),
                'opening_balance' => 500.00,
                'expected_cash' => 500.00,
            ]
        );

        $paymentMethods = [PaymentMethod::Cash, PaymentMethod::Cash, PaymentMethod::Instapay, PaymentMethod::Card, PaymentMethod::Wallet];
        $examService = $services->get('SRV-EXAM');
        $ecgService = $services->get('SRV-ECG');
        $sonarService = $services->get('SRV-SONAR');
        $hba1cService = $services->get('SRV-HBA1C');
        $followService = $services->get('SRV-FOLLOW');
        $year = $now->year;

        // 3. 225 Paid Invoices (196 past completed + 12 today paid/completed + 17 extra standalone procedure invoices)
        $completedPast = $pastAppointments->where('status', AppointmentStatus::Completed)->values();
        $paidToday = $todayAppointments->where('is_paid', true)->values();
        $allPaidAppointments = $completedPast->concat($paidToday)->values();

        $invoiceCounter = 0;

        foreach ($allPaidAppointments as $idx => $appointment) {
            $invoiceCounter++;
            $invoiceNumber = "INV-{$year}-".str_pad((string) $invoiceCounter, 5, '0', STR_PAD_LEFT);

            if (Invoice::where('invoice_number', $invoiceNumber)->exists()) {
                continue;
            }

            $dateKey = $appointment->appointment_date->toDateString();
            $isToday = $dateKey === $today->toDateString();
            /** @var CashShift $shift */
            $shift = $isToday
                ? $openShift
                : ($closedShiftsByDate->get($dateKey) ?? $closedShiftsByDate->first());

            $paidAt = $isToday
                ? $now->copy()->subMinutes(max(5, 160 - ($idx % 12) * 12))
                : $shift->opened_at->copy()->addMinutes(30 + ($idx % 8) * 25);

            $items = [];
            if ($appointment->type === AppointmentType::FollowUp && $followService) {
                $items[] = ['service_id' => $followService->id, 'description' => $followService->name, 'quantity' => 1, 'unit_price' => (float) $followService->default_price];
            } else {
                $items[] = ['service_id' => $examService?->id, 'description' => $examService?->name ?? 'كشف باطنة عام', 'quantity' => 1, 'unit_price' => (float) ($examService?->default_price ?? 350.00)];
            }

            if ($idx % 3 === 0 && $ecgService) {
                $items[] = ['service_id' => $ecgService->id, 'description' => $ecgService->name, 'quantity' => 1, 'unit_price' => (float) $ecgService->default_price];
            }
            if ($idx % 5 === 0 && $sonarService) {
                $items[] = ['service_id' => $sonarService->id, 'description' => $sonarService->name, 'quantity' => 1, 'unit_price' => (float) $sonarService->default_price];
            }
            if ($idx % 4 === 0 && $hba1cService) {
                $items[] = ['service_id' => $hba1cService->id, 'description' => $hba1cService->name, 'quantity' => 1, 'unit_price' => (float) $hba1cService->default_price];
            }

            $subtotal = round(collect($items)->sum(fn (array $item): float => $item['quantity'] * $item['unit_price']), 2);
            $discount = $idx % 7 === 0 ? 50.00 : 0.00;
            $total = round($subtotal - $discount, 2);
            $method = $paymentMethods[$idx % count($paymentMethods)];

            $invoice = Invoice::create([
                'invoice_number' => $invoiceNumber,
                'appointment_id' => $appointment->id,
                'patient_id' => $appointment->patient_id,
                'cash_shift_id' => $shift->id,
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'discount_reason' => $discount > 0 ? 'خصم عملاء المتابعة الدورية' : null,
                'total_amount' => $total,
                'paid_amount' => $total,
                'remaining_amount' => 0.00,
                'amount' => $total,
                'payment_method' => $method,
                'status' => InvoiceStatus::Paid,
                'paid_at' => $paidAt,
                'created_by' => $receptionUserId,
                'created_at' => $paidAt,
                'updated_at' => $paidAt,
            ]);

            foreach ($items as $item) {
                $invoice->items()->create([
                    'service_id' => $item['service_id'],
                    'description' => $item['description'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_price' => round($item['quantity'] * $item['unit_price'], 2),
                ]);
            }

            Payment::create([
                'invoice_id' => $invoice->id,
                'cash_shift_id' => $shift->id,
                'type' => PaymentType::Payment,
                'amount' => $total,
                'payment_method' => $method,
                'reference_number' => $method !== PaymentMethod::Cash ? 'REF-'.str_pad((string) ($invoiceCounter + 1000), 6, '0', STR_PAD_LEFT) : null,
                'paid_at' => $paidAt,
                'received_by' => $receptionUserId,
                'created_at' => $paidAt,
                'updated_at' => $paidAt,
            ]);
        }

        // Top up standalone procedure/lab paid invoices to reach 225 paid invoices
        $closedShiftsList = $closedShiftsByDate->values();
        while ($invoiceCounter < 225) {
            $invoiceCounter++;
            $invoiceNumber = "INV-{$year}-".str_pad((string) $invoiceCounter, 5, '0', STR_PAD_LEFT);

            if (Invoice::where('invoice_number', $invoiceNumber)->exists()) {
                continue;
            }

            /** @var CashShift $shift */
            $shift = $closedShiftsList[$invoiceCounter % $closedShiftsList->count()];
            /** @var Patient $patient */
            $patient = $patients[$invoiceCounter % $patients->count()];
            $paidAt = $shift->opened_at->copy()->addHours(3);
            $method = $paymentMethods[$invoiceCounter % count($paymentMethods)];
            $total = 300.00; // ECG 180 + HbA1c 120

            $invoice = Invoice::create([
                'invoice_number' => $invoiceNumber,
                'patient_id' => $patient->id,
                'cash_shift_id' => $shift->id,
                'subtotal' => $total,
                'discount_amount' => 0.00,
                'total_amount' => $total,
                'paid_amount' => $total,
                'remaining_amount' => 0.00,
                'amount' => $total,
                'payment_method' => $method,
                'status' => InvoiceStatus::Paid,
                'paid_at' => $paidAt,
                'created_by' => $receptionUserId,
                'created_at' => $paidAt,
                'updated_at' => $paidAt,
            ]);

            $invoice->items()->createMany([
                ['service_id' => $ecgService?->id, 'description' => 'رسم قلب ECG', 'quantity' => 1, 'unit_price' => 180.00, 'total_price' => 180.00],
                ['service_id' => $hba1cService?->id, 'description' => 'قياس سكر تراكمي فوري', 'quantity' => 1, 'unit_price' => 120.00, 'total_price' => 120.00],
            ]);

            Payment::create([
                'invoice_id' => $invoice->id,
                'cash_shift_id' => $shift->id,
                'type' => PaymentType::Payment,
                'amount' => $total,
                'payment_method' => $method,
                'paid_at' => $paidAt,
                'received_by' => $receptionUserId,
                'created_at' => $paidAt,
                'updated_at' => $paidAt,
            ]);
        }

        // 4. 15 Partially Paid Invoices (shows patient outstanding debt badges!)
        for ($i = 0; $i < 15; $i++) {
            $invoiceCounter++;
            $invoiceNumber = "INV-{$year}-".str_pad((string) $invoiceCounter, 5, '0', STR_PAD_LEFT);

            if (Invoice::where('invoice_number', $invoiceNumber)->exists()) {
                continue;
            }

            /** @var Patient $patient */
            $patient = $patients[2 + $i];
            /** @var CashShift $shift */
            $shift = $i < 2 ? $openShift : $closedShiftsList[$i % $closedShiftsList->count()];
            $timestamp = $i < 2 ? $now->copy()->subMinutes(45 - ($i * 10)) : $shift->opened_at->copy()->addHours(2);
            $subtotal = 630.00;
            $paid = 350.00;
            $remaining = 280.00;
            $method = $i % 2 === 0 ? PaymentMethod::Cash : PaymentMethod::Instapay;

            $invoice = Invoice::create([
                'invoice_number' => $invoiceNumber,
                'patient_id' => $patient->id,
                'cash_shift_id' => $shift->id,
                'subtotal' => $subtotal,
                'discount_amount' => 0.00,
                'total_amount' => $subtotal,
                'paid_amount' => $paid,
                'remaining_amount' => $remaining,
                'amount' => $subtotal,
                'payment_method' => $method,
                'status' => InvoiceStatus::PartiallyPaid,
                'created_by' => $receptionUserId,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);

            $invoice->items()->createMany([
                ['service_id' => $examService?->id, 'description' => 'كشف باطنة عام', 'quantity' => 1, 'unit_price' => 350.00, 'total_price' => 350.00],
                ['service_id' => $sonarService?->id, 'description' => 'سونار بطن وحوض', 'quantity' => 1, 'unit_price' => 280.00, 'total_price' => 280.00],
            ]);

            Payment::create([
                'invoice_id' => $invoice->id,
                'cash_shift_id' => $shift->id,
                'type' => PaymentType::Payment,
                'amount' => $paid,
                'payment_method' => $method,
                'paid_at' => $timestamp,
                'received_by' => $receptionUserId,
                'notes' => 'دفعة أولى — المتبقي يُسدّد في الزيارة القادمة',
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
        }

        // 5. 5 Refunded Invoices
        for ($i = 0; $i < 5; $i++) {
            $invoiceCounter++;
            $invoiceNumber = "INV-{$year}-".str_pad((string) $invoiceCounter, 5, '0', STR_PAD_LEFT);

            if (Invoice::where('invoice_number', $invoiceNumber)->exists()) {
                continue;
            }

            /** @var Patient $patient */
            $patient = $patients[20 + $i];
            /** @var CashShift $shift */
            $shift = $i === 0 ? $openShift : $closedShiftsList[($i * 4) % $closedShiftsList->count()];
            $timestamp = $i === 0 ? $now->copy()->subMinutes(20) : $shift->opened_at->copy()->addHours(3);

            $invoice = Invoice::create([
                'invoice_number' => $invoiceNumber,
                'patient_id' => $patient->id,
                'cash_shift_id' => $shift->id,
                'subtotal' => 280.00,
                'discount_amount' => 0.00,
                'total_amount' => 280.00,
                'paid_amount' => 0.00,
                'remaining_amount' => 280.00,
                'amount' => 280.00,
                'payment_method' => PaymentMethod::Cash,
                'status' => InvoiceStatus::Refunded,
                'created_by' => $receptionUserId,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);

            $invoice->items()->create([
                'service_id' => $sonarService?->id,
                'description' => 'سونار بطن وحوض',
                'quantity' => 1,
                'unit_price' => 280.00,
                'total_price' => 280.00,
            ]);

            Payment::create([
                'invoice_id' => $invoice->id,
                'cash_shift_id' => $shift->id,
                'type' => PaymentType::Payment,
                'amount' => 280.00,
                'payment_method' => PaymentMethod::Cash,
                'paid_at' => $timestamp->copy()->subMinutes(10),
                'received_by' => $receptionUserId,
            ]);

            Payment::create([
                'invoice_id' => $invoice->id,
                'cash_shift_id' => $shift->id,
                'type' => PaymentType::Refund,
                'amount' => 280.00,
                'payment_method' => PaymentMethod::Cash,
                'paid_at' => $timestamp,
                'received_by' => $accountant?->id ?? $receptionUserId,
                'reason' => 'تأجيل فحص السونار لعدم الصيام الكافي',
                'notes' => 'مرتجع: تأجيل فحص السونار لعدم الصيام الكافي',
            ]);
        }

        // 6. 65 Realistic Clinic Expenses spread across the last 35 days + today
        $expenseTemplates = [
            ['cat' => ExpenseCategory::MedicalSupplies, 'title' => 'شراء شرائط سكر وقفازات طبية ومطهرات', 'amount' => 340.00, 'method' => ExpensePaymentMethod::Cash],
            ['cat' => ExpenseCategory::Hospitality, 'title' => 'مياه معدنية وضيافة صالة الانتظار', 'amount' => 95.00, 'method' => ExpensePaymentMethod::Cash],
            ['cat' => ExpenseCategory::MedicalSupplies, 'title' => 'جل سونار ومناديل طبية وورق رسم قلب ECG', 'amount' => 260.00, 'method' => ExpensePaymentMethod::Cash],
            ['cat' => ExpenseCategory::Maintenance, 'title' => 'تنظيف وتعقيم وصيانة دورية للأجهزة', 'amount' => 220.00, 'method' => ExpensePaymentMethod::Cash],
            ['cat' => ExpenseCategory::Utilities, 'title' => 'فاتورة كهرباء ومياه وإنترنت العيادة', 'amount' => 580.00, 'method' => ExpensePaymentMethod::Transfer],
            ['cat' => ExpenseCategory::Salaries, 'title' => 'دفعة رواتب ومكافآت طاقم التمريض والاستقبال', 'amount' => 1450.00, 'method' => ExpensePaymentMethod::Transfer],
            ['cat' => ExpenseCategory::Other, 'title' => 'ورق طباعة A5 للروشتات وحبر طابعة', 'amount' => 190.00, 'method' => ExpensePaymentMethod::Cash],
        ];

        for ($i = 0; $i < 65; $i++) {
            $tpl = $expenseTemplates[$i % count($expenseTemplates)];
            $isToday = $i < 2;
            $daysAgo = $isToday ? 0 : (($i - 2) % 34) + 1;
            $expenseDate = $today->copy()->subDays($daysAgo);
            $dateKey = $expenseDate->toDateString();
            $title = $tpl['title'].' (#'.($i + 1).')';

            $shiftId = null;
            if ($tpl['method'] === ExpensePaymentMethod::Cash) {
                $shiftId = $isToday
                    ? $openShift->id
                    : $closedShiftsByDate->get($dateKey)?->id;
            }

            Expense::firstOrCreate(
                [
                    'title' => $title,
                    'expense_date' => $dateKey,
                ],
                [
                    'cash_shift_id' => $shiftId,
                    'category' => $tpl['cat'],
                    'amount' => $tpl['amount'] + (($i % 4) * 15),
                    'payment_method' => $tpl['method'],
                    'notes' => 'مصروف تشغيلي موثق بفاتورة العيادة',
                    'created_by' => $receptionUserId,
                ]
            );
        }

        // 7. Mathematically reconcile all 30 closed shifts (26 exact match, 2 shortage -20, 2 overage +10)
        foreach ($closedShiftsList as $idx => $shift) {
            $expected = $shift->calculateExpectedCash();
            $targetDiff = match ($idx) {
                4, 18 => -20.00,
                11, 25 => 10.00,
                default => 0.00,
            };
            $actual = round(max(0.0, $expected + $targetDiff), 2);
            $actualDiff = round($actual - $expected, 2);

            $shift->update([
                'expected_cash' => $expected,
                'actual_cash' => $actual,
                'difference' => $actualDiff,
                'closing_notes' => match (true) {
                    $actualDiff < 0 => 'عجز بسيط في الفكة — تمت مراجعته واعتماده.',
                    $actualDiff > 0 => 'زيادة طفيفة في تسليم العهدة النقدية.',
                    default => 'مطابقة تامة للعهدة النقدية دون أي فروق.',
                },
            ]);
        }

        $openShift->update([
            'expected_cash' => $openShift->calculateExpectedCash(),
        ]);
    }

    /**
     * Seeds 80 WhatsApp logs (56 sent, 14 skipped, 10 failed).
     *
     * @param  Collection<int, Patient>  $patients
     * @param  Collection<int, Appointment>  $pastAppointments
     * @param  Collection<int, Appointment>  $todayAppointments
     */
    private function seedWhatsappLogs(
        Collection $patients,
        Collection $pastAppointments,
        Collection $todayAppointments,
        ?Admin $receptionist,
        Carbon $now,
    ): void {
        $allAppointments = $todayAppointments->concat($pastAppointments)->values();
        $types = [
            WhatsappMessageType::BookingConfirmation,
            WhatsappMessageType::AppointmentReminder,
            WhatsappMessageType::QueueTurnAlert,
            WhatsappMessageType::PrescriptionReady,
        ];

        for ($i = 0; $i < 80; $i++) {
            /** @var Patient $patient */
            $patient = $patients[$i % $patients->count()];
            $appointment = $allAppointments[$i % $allAppointments->count()] ?? null;
            $type = $types[$i % count($types)];

            $status = match (true) {
                $i < 56 => WhatsappLogStatus::Sent,
                $i < 70 => WhatsappLogStatus::Skipped,
                default => WhatsappLogStatus::Failed,
            };

            $metaId = $status === WhatsappLogStatus::Sent
                ? 'wamid.DEMO_'.str_pad((string) ($i + 1), 6, '0', STR_PAD_LEFT)
                : null;

            $formattedPhone = '2'.$patient->phone;

            WhatsappLog::firstOrCreate(
                [
                    'recipient_phone' => $formattedPhone,
                    'appointment_id' => $appointment?->id,
                    'message_type' => $type,
                ],
                [
                    'patient_id' => $patient->id,
                    'template_name' => $type->value,
                    'payload' => [
                        'language' => 'ar',
                        'clinic_name' => 'عيادة د. أحمد المنصوري',
                    ],
                    'status' => $status,
                    'meta_message_id' => $metaId,
                    'error_message' => match ($status) {
                        WhatsappLogStatus::Failed => 'Meta API (#131026) Message undeliverable — يُرجى التحقق من تفعيل واتساب على الرقم وإعادة المحاولة.',
                        WhatsappLogStatus::Skipped => 'تكامل واتساب معطّل حالياً (WHATSAPP_ENABLED=false).',
                        default => null,
                    },
                    'sent_at' => $status === WhatsappLogStatus::Sent ? $now->copy()->subHours($i + 1) : null,
                    'triggered_by' => $receptionist?->id,
                ]
            );
        }
    }

    private function buildMinimalPdf(string $label): string
    {
        $safe = preg_replace('/[^\x20-\x7E]/', '', $label) ?: 'Dr.Code Medical Attachment';

        return "%PDF-1.4\n1 0 obj<< /Type /Catalog /Pages 2 0 R >>endobj\n2 0 obj<< /Type /Pages /Kids [3 0 R] /Count 1 >>endobj\n3 0 obj<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 144] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>endobj\n4 0 obj<< /Length ".(strlen($safe) + 44)." >>stream\nBT /F1 12 Tf 20 80 Td ({$safe}) Tj ET\nendstream\nendobj\n5 0 obj<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>endobj\nxref\n0 6\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \n0000000241 00000 n \n0000000360 00000 n \ntrailer<< /Size 6 /Root 1 0 R >>\nstartxref\n430\n%%EOF";
    }
}
