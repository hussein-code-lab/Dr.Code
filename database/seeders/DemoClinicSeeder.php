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
use Illuminate\Support\Facades\Storage;

class DemoClinicSeeder extends Seeder
{
    /** @var array<string, int> */
    private array $queueCounters = [];

    public function run(): void
    {
        $this->seedClinicSettings();
        $services = $this->seedServices();
        $this->seedMedicines();

        $doctor = Admin::where('email', 'doctor@admin.com')->first();
        $receptionist = Admin::where('email', 'reception@admin.com')->first();
        $accountant = Admin::where('email', 'accountant@admin.com')->first();

        $this->seedPrescriptionTemplates($doctor);
        $patients = $this->seedPatients();

        // Idempotency guard for transactional demo records
        $markerPatient = $patients->first();
        if ($markerPatient && $markerPatient->appointments()->exists()) {
            return;
        }

        // Preload any existing queue numbers by date so unique constraints are never broken
        Appointment::query()
            ->selectRaw('DATE(appointment_date) as date_key, MAX(queue_number) as max_queue')
            ->groupBy('date_key')
            ->get()
            ->each(function ($row): void {
                $this->queueCounters[(string) $row->date_key] = (int) $row->max_queue;
            });

        $this->seedPatientVitalsHistory($patients, $doctor);
        $this->seedMedicalAttachments($patients, $doctor);

        [$pastAppointments, $todayAppointments] = $this->seedAppointmentsAndConsultations($patients, $doctor);
        $this->seedFinancialData($patients, $services, $pastAppointments, $todayAppointments, $receptionist, $accountant);
        $this->seedWhatsappLogs($patients, $pastAppointments, $todayAppointments, $receptionist);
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
     * @return Collection<int, Patient>
     */
    private function seedPatients(): Collection
    {
        $bloodGroups = BloodGroup::cases();

        $profiles = [
            // 1-8: Patients with critical clinical alerts (allergies / pregnancy / kidney insufficiency)
            ['name' => 'محمد عبد الرحمن السيد', 'phone' => '01010010001', 'gender' => Gender::Male, 'birth_date' => '1972-04-12', 'allergies' => ['بنسلين', 'أموكسيسيلين'], 'chronic' => ['السكري من النوع الثاني', 'ارتفاع ضغط الدم'], 'alert' => 'حساسية شديدة من البنسلين ومشتقاته — استخدام الماكروليد بديلاً.', 'pregnant' => false],
            ['name' => 'سارة محمود الشناوي', 'phone' => '01010010002', 'gender' => Gender::Female, 'birth_date' => '1994-08-21', 'allergies' => ['سلفا'], 'chronic' => ['قصور الغدة الدرقية'], 'alert' => 'المريضة حامل بالشهر الخامس — تجنب الأدوية المصنفة فئة D/X.', 'pregnant' => true],
            ['name' => 'إبراهيم حسن الدسوقي', 'phone' => '01110010003', 'gender' => Gender::Male, 'birth_date' => '1960-11-03', 'allergies' => ['أسبرين', 'مضادات الالتهاب غير الستيرويدية'], 'chronic' => ['قصور كلوي مزمن (المرحلة الثالثة)', 'ارتفاع ضغط الدم'], 'alert' => 'قصور كلوي مزمن — ممنوع تماماً المسكنات NSAIDs وتعديل جرعات المضادات.', 'pregnant' => false],
            ['name' => 'نورهان طارق الغندور', 'phone' => '01210010004', 'gender' => Gender::Female, 'birth_date' => '1997-02-15', 'allergies' => ['سلفا', 'ديكلوفيناك'], 'chronic' => ['الربو الشعبي'], 'alert' => 'فترة رضاعة طبيعية — تجنب حاصرات بيتا غير الانتقائية.', 'pregnant' => true],
            ['name' => 'محمود سعيد العزبي', 'phone' => '01510010005', 'gender' => Gender::Male, 'birth_date' => '1968-09-18', 'allergies' => ['بنسلين'], 'chronic' => ['السكري من النوع الثاني', 'ارتفاع الكوليسترول'], 'alert' => 'حساسية بنسلين موثقة مع طفح جلدي حاد.', 'pregnant' => false],
            ['name' => 'إيمان خالد المنياوي', 'phone' => '01010010006', 'gender' => Gender::Female, 'birth_date' => '1991-06-29', 'allergies' => ['أسبرين'], 'chronic' => ['الربو الشعبي'], 'alert' => 'ربو حساس للأسبرين — يُمنع الأسبرين والكاتافلام.', 'pregnant' => false],
            ['name' => 'أحمد فتحي البلتاجي', 'phone' => '01110010007', 'gender' => Gender::Male, 'birth_date' => '1958-01-25', 'allergies' => ['سلفا'], 'chronic' => ['ارتفاع ضغط الدم', 'السكري من النوع الثاني'], 'alert' => 'يتناول أدوية سيولة دم يومياً — مراعاة التداخلات الدوائية.', 'pregnant' => false],
            ['name' => 'هدير سامي عبد العزيز', 'phone' => '01210010008', 'gender' => Gender::Female, 'birth_date' => '1995-12-09', 'allergies' => ['بنسلين'], 'chronic' => [], 'alert' => 'حامل بالشهر السابع وحساسية بنسلين.', 'pregnant' => true],

            // 9-14: Additional chronic disease patients (total 12+ chronic patients)
            ['name' => 'عادل مصطفى الجمال', 'phone' => '01010010009', 'gender' => Gender::Male, 'birth_date' => '1965-03-14', 'allergies' => [], 'chronic' => ['السكري من النوع الثاني', 'ارتفاع ضغط الدم'], 'alert' => null, 'pregnant' => false],
            ['name' => 'فاطمة الزهراء علي', 'phone' => '01110010010', 'gender' => Gender::Female, 'birth_date' => '1974-07-08', 'allergies' => [], 'chronic' => ['قصور الغدة الدرقية', 'ارتفاع ضغط الدم'], 'alert' => null, 'pregnant' => false],
            ['name' => 'حسام الدين فؤاد', 'phone' => '01210010011', 'gender' => Gender::Male, 'birth_date' => '1979-05-22', 'allergies' => [], 'chronic' => ['ارتفاع ضغط الدم'], 'alert' => null, 'pregnant' => false],
            ['name' => 'منى عبد الفتاح سالم', 'phone' => '01510010012', 'gender' => Gender::Female, 'birth_date' => '1970-10-11', 'allergies' => [], 'chronic' => ['السكري من النوع الثاني'], 'alert' => null, 'pregnant' => false],
            ['name' => 'طارق نبيل الشربيني', 'phone' => '01010010013', 'gender' => Gender::Male, 'birth_date' => '1982-08-30', 'allergies' => [], 'chronic' => ['الربو الشعبي'], 'alert' => null, 'pregnant' => false],
            ['name' => 'نادية كمال الدين', 'phone' => '01110010014', 'gender' => Gender::Female, 'birth_date' => '1963-04-04', 'allergies' => [], 'chronic' => ['السكري من النوع الثاني', 'قصور الغدة الدرقية'], 'alert' => null, 'pregnant' => false],

            // 15-35: Diverse Egyptian patients (children, young adults, seniors)
            ['name' => 'يوسف أحمد عبد اللطيف', 'phone' => '01210010015', 'gender' => Gender::Male, 'birth_date' => '2016-05-10', 'allergies' => [], 'chronic' => [], 'alert' => null, 'pregnant' => false],
            ['name' => 'مريم علاء الدين حسن', 'phone' => '01510010016', 'gender' => Gender::Female, 'birth_date' => '2018-09-19', 'allergies' => [], 'chronic' => [], 'alert' => null, 'pregnant' => false],
            ['name' => 'كريم شريف أبو العلا', 'phone' => '01010010017', 'gender' => Gender::Male, 'birth_date' => '1993-01-17', 'allergies' => [], 'chronic' => [], 'alert' => null, 'pregnant' => false],
            ['name' => 'ياسمين هشام نصار', 'phone' => '01110010018', 'gender' => Gender::Female, 'birth_date' => '1996-11-28', 'allergies' => [], 'chronic' => [], 'alert' => null, 'pregnant' => false],
            ['name' => 'مصطفى جمال الشرقاوي', 'phone' => '01210010019', 'gender' => Gender::Male, 'birth_date' => '1988-03-07', 'allergies' => [], 'chronic' => [], 'alert' => null, 'pregnant' => false],
            ['name' => 'آية محمد الطنطاوي', 'phone' => '01510010020', 'gender' => Gender::Female, 'birth_date' => '1999-06-14', 'allergies' => [], 'chronic' => [], 'alert' => null, 'pregnant' => false],
            ['name' => 'عمر وليد الصاوي', 'phone' => '01010010021', 'gender' => Gender::Male, 'birth_date' => '2001-02-20', 'allergies' => [], 'chronic' => [], 'alert' => null, 'pregnant' => false],
            ['name' => 'دعاء أشرف المتولي', 'phone' => '01110010022', 'gender' => Gender::Female, 'birth_date' => '1986-12-03', 'allergies' => [], 'chronic' => [], 'alert' => null, 'pregnant' => false],
            ['name' => 'خالد رأفت الخولي', 'phone' => '01210010023', 'gender' => Gender::Male, 'birth_date' => '1977-07-16', 'allergies' => [], 'chronic' => [], 'alert' => null, 'pregnant' => false],
            ['name' => 'سلمى ياسر البنا', 'phone' => '01510010024', 'gender' => Gender::Female, 'birth_date' => '2003-04-25', 'allergies' => [], 'chronic' => [], 'alert' => null, 'pregnant' => false],
            ['name' => 'عمرو حسين الزناتي', 'phone' => '01010010025', 'gender' => Gender::Male, 'birth_date' => '1985-10-12', 'allergies' => [], 'chronic' => [], 'alert' => null, 'pregnant' => false],
            ['name' => 'هبة الله سمير زايد', 'phone' => '01110010026', 'gender' => Gender::Female, 'birth_date' => '1990-08-05', 'allergies' => [], 'chronic' => [], 'alert' => null, 'pregnant' => false],
            ['name' => 'شريف مجدي العطار', 'phone' => '01210010027', 'gender' => Gender::Male, 'birth_date' => '1980-01-31', 'allergies' => [], 'chronic' => [], 'alert' => null, 'pregnant' => false],
            ['name' => 'رنا تامر السعيد', 'phone' => '01510010028', 'gender' => Gender::Female, 'birth_date' => '1998-05-11', 'allergies' => [], 'chronic' => [], 'alert' => null, 'pregnant' => false],
            ['name' => 'السيد عبد الحميد عمار', 'phone' => '01010010029', 'gender' => Gender::Male, 'birth_date' => '1954-09-23', 'allergies' => [], 'chronic' => [], 'alert' => null, 'pregnant' => false],
            ['name' => 'زينب محمد المغازي', 'phone' => '01110010030', 'gender' => Gender::Female, 'birth_date' => '1959-11-18', 'allergies' => [], 'chronic' => [], 'alert' => null, 'pregnant' => false],
            ['name' => 'زياد هاني عبد المعطي', 'phone' => '01210010031', 'gender' => Gender::Male, 'birth_date' => '2014-03-09', 'allergies' => [], 'chronic' => [], 'alert' => null, 'pregnant' => false],
            ['name' => 'ملك أحمد السباعي', 'phone' => '01510010032', 'gender' => Gender::Female, 'birth_date' => '2012-07-27', 'allergies' => [], 'chronic' => [], 'alert' => null, 'pregnant' => false],
            ['name' => 'باسم عصام الهواري', 'phone' => '01010010033', 'gender' => Gender::Male, 'birth_date' => '1984-06-06', 'allergies' => [], 'chronic' => [], 'alert' => null, 'pregnant' => false],
            ['name' => 'أسماء رضا القاضي', 'phone' => '01110010034', 'gender' => Gender::Female, 'birth_date' => '1992-02-14', 'allergies' => [], 'chronic' => [], 'alert' => null, 'pregnant' => false],
            ['name' => 'وليد صبحي النجار', 'phone' => '01210010035', 'gender' => Gender::Male, 'birth_date' => '1976-12-20', 'allergies' => [], 'chronic' => [], 'alert' => null, 'pregnant' => false],
        ];

        $patients = collect();

        foreach ($profiles as $index => $profile) {
            $bloodGroup = $bloodGroups[$index % count($bloodGroups)];
            $existingPatient = Patient::where('phone', $profile['phone'])->first();

            $patient = Patient::updateOrCreate(
                ['phone' => $profile['phone']],
                [
                    'code' => $existingPatient?->code ?? ('PAT-'.now()->year.'-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT)),
                    'name' => $profile['name'],
                    'gender' => $profile['gender'],
                    'birth_date' => $profile['birth_date'],
                    'blood_group' => $bloodGroup,
                    'blood_type' => $bloodGroup->value,
                    'drug_allergies' => $profile['allergies'] !== [] ? $profile['allergies'] : null,
                    'chronic_diseases' => $profile['chronic'] !== [] ? $profile['chronic'] : null,
                    'clinical_alert_notes' => $profile['alert'],
                    'is_pregnant_or_lactating' => $profile['pregnant'],
                    'notes' => $profile['chronic'] !== [] ? 'حالة متابعة دورية منتظمة بالعيادة.' : null,
                ]
            );

            $patients->push($patient);
        }

        return $patients;
    }

    /**
     * @param  Collection<int, Patient>  $patients
     */
    private function seedPatientVitalsHistory(Collection $patients, ?Admin $doctor): void
    {
        // First 10 chronic patients get 5 chronological readings over the past 3 months
        $chronicPatients = $patients->filter(fn (Patient $p): bool => ! empty($p->chronic_diseases))->take(10)->values();

        foreach ($chronicPatients as $idx => $patient) {
            $baseSystolic = 148 - ($idx % 3) * 4;
            $baseDiastolic = 92 - ($idx % 3) * 2;
            $baseWeight = 86.0 - ($idx % 4) * 3.5;
            $baseSugar = 195 - ($idx % 3) * 15;

            foreach ([85, 65, 45, 22, 5] as $step => $daysAgo) {
                PatientVitals::create([
                    'patient_id' => $patient->id,
                    'blood_pressure_systolic' => max(118, $baseSystolic - ($step * 4)),
                    'blood_pressure_diastolic' => max(75, $baseDiastolic - ($step * 2)),
                    'heart_rate' => 76 + ($step % 3) * 3,
                    'temperature' => 36.8 + ($step % 2) * 0.2,
                    'weight_kg' => round(max(58.0, $baseWeight - ($step * 0.9)), 2),
                    'blood_sugar' => max(105, $baseSugar - ($step * 14)),
                    'oxygen_saturation' => 97 + ($step % 2),
                    'recorded_by' => $doctor?->id,
                    'recorded_at' => now()->subDays($daysAgo)->setTime(17, 30),
                ]);
            }
        }
    }

    /**
     * @param  Collection<int, Patient>  $patients
     */
    private function seedMedicalAttachments(Collection $patients, ?Admin $doctor): void
    {
        $attachmentsSpec = [
            ['patient_idx' => 0, 'type' => MedicalAttachmentType::LabTest, 'title' => 'تحليل سكر تراكمي HbA1c', 'lab' => 'معمل المختبر — المنصورة', 'summary' => 'HbA1c = 8.4% (مرتفع — يحتاج تعديل جرعة علاج السكري)', 'abnormal' => true, 'days_ago' => 12],
            ['patient_idx' => 0, 'type' => MedicalAttachmentType::LabTest, 'title' => 'وظائف كلى وصورة دم كاملة CBC', 'lab' => 'معمل البرج', 'summary' => 'وظائف الكلى ضمن الطبيعي، هيموجلوبين 13.4', 'abnormal' => false, 'days_ago' => 4],
            ['patient_idx' => 1, 'type' => MedicalAttachmentType::LabTest, 'title' => 'تحليل وظائف الغدة الدرقية TSH & FT4', 'lab' => 'معمل ألفا', 'summary' => 'TSH = 5.8 mIU/L (مرتفع نسبياً للحمل — زيادة جرعة الثيروكسين)', 'abnormal' => true, 'days_ago' => 9],
            ['patient_idx' => 2, 'type' => MedicalAttachmentType::LabTest, 'title' => 'وظائف كلى Creatinine & Urea', 'lab' => 'معمل المختبر', 'summary' => 'Creatinine = 2.1 mg/dL, eGFR = 38 (قصور كلوي مزمن مستقر)', 'abnormal' => true, 'days_ago' => 6],
            ['patient_idx' => 2, 'type' => MedicalAttachmentType::Radiology, 'title' => 'سونار على البطن والحوض والكلى', 'lab' => 'مركز المنصورة للأشعة', 'summary' => 'تغيرات برانشيمية بسيطة بالكلى دون انسداد أو حصوات', 'abnormal' => false, 'days_ago' => 20],
            ['patient_idx' => 3, 'type' => MedicalAttachmentType::LabTest, 'title' => 'صورة دم كاملة CBC', 'lab' => 'معمل البرج', 'summary' => 'الهيموجلوبين 10.1 g/dL (أنيميا نقص حديد خفيفة)', 'abnormal' => true, 'days_ago' => 14],
            ['patient_idx' => 4, 'type' => MedicalAttachmentType::LabTest, 'title' => 'دهون الدم والكوليسترول Lipid Profile', 'lab' => 'معمل رويال لاب', 'summary' => 'LDL = 165 mg/dL (مرتفع — بدء علاج ستاتين)', 'abnormal' => true, 'days_ago' => 18],
            ['patient_idx' => 4, 'type' => MedicalAttachmentType::Radiology, 'title' => 'رسم قلب كهربائي ECG', 'lab' => 'عيادة د. أحمد المنصوري', 'summary' => 'إيقاع جيبي منتظم بدون علامات قصور حاد', 'abnormal' => false, 'days_ago' => 3],
            ['patient_idx' => 5, 'type' => MedicalAttachmentType::Radiology, 'title' => 'أشعة عادية على الصدر Chest X-Ray', 'lab' => 'مركز النيل للأشعة', 'summary' => 'رئتان سليمتان بدون ارتشاحات أو التهاب رئوي', 'abnormal' => false, 'days_ago' => 11],
            ['patient_idx' => 6, 'type' => MedicalAttachmentType::LabTest, 'title' => 'تحليل سيولة الدم INR & PT', 'lab' => 'معمل المختبر', 'summary' => 'INR = 2.3 (ضمن النطاق العلاجي المطلوب)', 'abnormal' => false, 'days_ago' => 7],
            ['patient_idx' => 8, 'type' => MedicalAttachmentType::LabTest, 'title' => 'سكر صائم وفاطر بعد ساعتين', 'lab' => 'معمل البرج', 'summary' => 'صائم 118 — فاطر 162 (تحسن جيد في الاستجابة)', 'abnormal' => false, 'days_ago' => 5],
            ['patient_idx' => 9, 'type' => MedicalAttachmentType::Radiology, 'title' => 'سونار على الغدة الدرقية', 'lab' => 'مركز الدلتا للأشعة', 'summary' => 'حجم الغدة طبيعي دون عقيدات مقلقة', 'abnormal' => false, 'days_ago' => 25],
            ['patient_idx' => 10, 'type' => MedicalAttachmentType::MedicalReport, 'title' => 'تقرير متابعة ضغط الدم 24 ساعة', 'lab' => 'مستشفى المنصورة التخصصي', 'summary' => 'متوسط الضغط النهاري 132/84 — استجابة ممتازة للعلاج', 'abnormal' => false, 'days_ago' => 15],
            ['patient_idx' => 11, 'type' => MedicalAttachmentType::LabTest, 'title' => 'وظائف كبد كاملة ALT & AST', 'lab' => 'معمل ألفا', 'summary' => 'إنزيمات الكبد ضمن المعدلات الطبيعية', 'abnormal' => false, 'days_ago' => 10],
            ['patient_idx' => 12, 'type' => MedicalAttachmentType::ExternalPrescription, 'title' => 'روشتة سابقة لمتابعة حساسية الصدر', 'lab' => 'ملف سابق للمريض', 'summary' => 'بخاخ موسع شعب وكورتيكوستيرويد استنشاقي', 'abnormal' => false, 'days_ago' => 28],
        ];

        $disk = Storage::disk('local');

        foreach ($attachmentsSpec as $index => $spec) {
            /** @var Patient $patient */
            $patient = $patients[$spec['patient_idx']];
            $fileName = 'demo-attachment-'.($index + 1).'.pdf';
            $filePath = "medical-attachments/{$patient->id}/{$fileName}";
            $pdfContent = $this->buildMinimalPdf("Dr.Code Demo Medical Report #{$index} - Patient {$patient->code}");

            $disk->put($filePath, $pdfContent);

            MedicalAttachment::create([
                'patient_id' => $patient->id,
                'type' => $spec['type'],
                'title' => $spec['title'],
                'test_date' => today()->subDays($spec['days_ago'])->toDateString(),
                'lab_or_center_name' => $spec['lab'],
                'result_summary' => $spec['summary'],
                'is_abnormal' => $spec['abnormal'],
                'file_path' => $filePath,
                'file_name' => $fileName,
                'mime_type' => 'application/pdf',
                'file_size' => strlen($pdfContent),
                'uploaded_by' => $doctor?->id,
            ]);
        }
    }

    /**
     * @param  Collection<int, Patient>  $patients
     * @return array{0: Collection<int, Appointment>, 1: Collection<int, Appointment>}
     */
    private function seedAppointmentsAndConsultations(Collection $patients, ?Admin $doctor): array
    {
        $clinicalScenarios = [
            ['complaint' => 'ارتفاع ضغط الدم وصداع نصفي صباحي', 'diagnosis' => 'ارتفاع أولي في ضغط الدم الشرياني', 'advice' => 'تقليل الملح والالتزام بالجرعة اليومية', 'meds' => [['Concor 5mg', 'قرص واحد', 'مرة صباحاً', '30 يوماً', 'بعد الإفطار'], ['Aspocid 75mg', 'قرص واحد', 'مرة يومياً', '30 يوماً', 'بعد الغداء']]],
            ['complaint' => 'حرقان بالمعدة وحموضة متكررة بعد الأكل', 'diagnosis' => 'التهاب جدار المعدة وارتجاع مريئي', 'advice' => 'تجنب الدسم والمنبهات قبل النوم', 'meds' => [['Controloc 40mg', 'قرص واحد', 'مرة صباحاً', '14 يوماً', 'قبل الإفطار بنصف ساعة'], ['Motilium 10mg', 'قرص واحد', '3 مرات يومياً', '7 أيام', 'قبل الأكل بربع ساعة']]],
            ['complaint' => 'كحة جافة وارتفاع طفيف بدرجة الحرارة وإرهاق', 'diagnosis' => 'التهاب حاد بالجهاز التنفسي العلوي', 'advice' => 'سوائل دافئة وراحة تامة 3 أيام', 'meds' => [['Panadol Extra', 'قرصان', 'كل 8 ساعات', '5 أيام', 'بعد الأكل'], ['Zyrtec 10mg', 'قرص واحد', 'مرة مساءً', '7 أيام', 'قبل النوم']]],
            ['complaint' => 'متابعة السكر التراكمي وتنميل بالأطراف', 'diagnosis' => 'السكري من النوع الثاني — متابعة دورية', 'advice' => 'تنظيم الوجبات والمشي اليومي 30 دقيقة', 'meds' => [['Glucophage 1000mg', 'قرص واحد', 'مرتين يومياً', '30 يوماً', 'مع الأكل'], ['Milga Advance', 'قرص واحد', 'مرة يومياً', '30 يوماً', 'بعد الغداء']]],
            ['complaint' => 'تقلصات بالبطن وانتفاخ مزمن', 'diagnosis' => 'متلازمة القولون العصبي', 'advice' => 'تجنب البقوليات والمشروبات الغازية', 'meds' => [['Colona', 'قرص واحد', '3 مرات يومياً', '14 يوماً', 'قبل الأكل بـ 20 دقيقة'], ['Spasmo-Digestin', 'قرص واحد', '3 مرات يومياً', '14 يوماً', 'وسط الأكل']]],
            ['complaint' => 'خمول وإرهاق عام وزيادة بالوزن', 'diagnosis' => 'متابعة قصور الغدة الدرقية', 'advice' => 'تحليل TSH بعد 6 أسابيع', 'meds' => [['Euthyrox 50mcg', 'قرص واحد', 'مرة صباحاً', '30 يوماً', 'على الريق قبل الإفطار بنصف ساعة']]],
        ];

        $pastAppointments = collect();

        // 1. 45 past completed appointments spread across last 30 days
        for ($i = 0; $i < 45; $i++) {
            $daysAgo = ($i % 28) + 1;
            $date = today()->subDays($daysAgo);
            if ($date->isFriday()) {
                $date = $date->subDay();
            }

            /** @var Patient $patient */
            $patient = $patients[$i % $patients->count()];
            $type = match ($i % 5) {
                0, 1, 2 => AppointmentType::Examination,
                3 => AppointmentType::FollowUp,
                default => AppointmentType::Consultation,
            };

            $appointment = Appointment::create([
                'patient_id' => $patient->id,
                'doctor_id' => $doctor?->id,
                'appointment_date' => $date->toDateString(),
                'queue_number' => $this->nextQueueFor($date),
                'type' => $type,
                'status' => AppointmentStatus::Completed,
                'source' => $i % 3 === 0 ? AppointmentSource::Online : AppointmentSource::Reception,
                'is_emergency' => false,
                'fee' => $type->defaultFee(),
                'is_paid' => true,
                'notes' => $clinicalScenarios[$i % count($clinicalScenarios)]['complaint'],
                'created_at' => $date->copy()->setTime(16 + ($i % 5), 10),
                'updated_at' => $date->copy()->setTime(16 + ($i % 5), 35),
            ]);

            $this->createConsultationWithPrescription(
                $appointment,
                $clinicalScenarios[$i % count($clinicalScenarios)],
                $date->copy()->setTime(16 + ($i % 5), 25)
            );

            $pastAppointments->push($appointment);
        }

        // 2. 14 appointments for today()
        $todayAppointments = collect();
        $todayDate = today();

        // 4 completed
        for ($i = 0; $i < 4; $i++) {
            $patient = $patients[14 + $i];
            $type = $i === 3 ? AppointmentType::FollowUp : AppointmentType::Examination;
            $appt = Appointment::create([
                'patient_id' => $patient->id,
                'doctor_id' => $doctor?->id,
                'appointment_date' => $todayDate->toDateString(),
                'queue_number' => $this->nextQueueFor($todayDate),
                'type' => $type,
                'status' => AppointmentStatus::Completed,
                'source' => $i % 2 === 0 ? AppointmentSource::Online : AppointmentSource::Reception,
                'is_emergency' => false,
                'fee' => $type->defaultFee(),
                'is_paid' => true,
                'notes' => $clinicalScenarios[$i]['complaint'],
            ]);
            $this->createConsultationWithPrescription($appt, $clinicalScenarios[$i], now()->subMinutes(40 - ($i * 8)));
            $todayAppointments->push($appt);
        }

        // 1 in_consultation — Patient #0 has critical penicillin allergy alert!
        $inConsultPatient = $patients[0];
        $inConsultAppt = Appointment::create([
            'patient_id' => $inConsultPatient->id,
            'doctor_id' => $doctor?->id,
            'appointment_date' => $todayDate->toDateString(),
            'queue_number' => $this->nextQueueFor($todayDate),
            'type' => AppointmentType::Examination,
            'status' => AppointmentStatus::InConsultation,
            'source' => AppointmentSource::Reception,
            'is_emergency' => false,
            'fee' => AppointmentType::Examination->defaultFee(),
            'is_paid' => true,
            'notes' => 'متابعة ضبط السكر التراكمي والضغط — تنبيه حساسية بنسلين',
        ]);
        Consultation::create([
            'appointment_id' => $inConsultAppt->id,
            'patient_id' => $inConsultPatient->id,
            'vitals' => [
                'blood_pressure' => '138/86',
                'pulse' => 80,
                'temperature' => 37.0,
                'weight' => 84.5,
                'blood_sugar' => 158,
                'oxygen_saturation' => 98,
            ],
            'chief_complaint' => 'متابعة السكر التراكمي المرتفع وشعور بإرهاق بسيط',
            'diagnosis' => 'السكري من النوع الثاني — يحتاج تعديل الجرعة',
            'internal_notes' => 'الالتزام بتجنب البنسلين تماماً نظراً للحساسية الموثقة.',
        ]);
        $todayAppointments->push($inConsultAppt);

        // 7 waiting appointments (one is emergency for priority testing!)
        for ($i = 0; $i < 7; $i++) {
            $patient = $patients[18 + $i];
            $isEmergency = $i === 4;
            $type = $isEmergency
                ? AppointmentType::Consultation
                : ($i % 3 === 0 ? AppointmentType::FollowUp : AppointmentType::Examination);

            $appt = Appointment::create([
                'patient_id' => $patient->id,
                'doctor_id' => $doctor?->id,
                'appointment_date' => $todayDate->toDateString(),
                'queue_number' => $this->nextQueueFor($todayDate),
                'type' => $type,
                'status' => AppointmentStatus::Waiting,
                'source' => $i % 2 === 0 ? AppointmentSource::Online : AppointmentSource::Reception,
                'is_emergency' => $isEmergency,
                'fee' => $type->defaultFee(),
                'is_paid' => $i < 4,
                'notes' => $isEmergency ? 'حالة طارئة — ارتفاع حاد مفاجئ بضغط الدم' : 'حجز كشف يومي',
            ]);
            $todayAppointments->push($appt);
        }

        // 1 no_show + 1 cancelled
        $todayAppointments->push(Appointment::create([
            'patient_id' => $patients[25]->id,
            'doctor_id' => $doctor?->id,
            'appointment_date' => $todayDate->toDateString(),
            'queue_number' => $this->nextQueueFor($todayDate),
            'type' => AppointmentType::Examination,
            'status' => AppointmentStatus::NoShow,
            'source' => AppointmentSource::Online,
            'is_emergency' => false,
            'fee' => AppointmentType::Examination->defaultFee(),
            'is_paid' => false,
            'notes' => 'لم يحضر المريض في الموعد المحدد',
        ]));

        $todayAppointments->push(Appointment::create([
            'patient_id' => $patients[26]->id,
            'doctor_id' => $doctor?->id,
            'appointment_date' => $todayDate->toDateString(),
            'queue_number' => $this->nextQueueFor($todayDate),
            'type' => AppointmentType::FollowUp,
            'status' => AppointmentStatus::Cancelled,
            'source' => AppointmentSource::Online,
            'is_emergency' => false,
            'fee' => AppointmentType::FollowUp->defaultFee(),
            'is_paid' => false,
            'notes' => 'تم الإلغاء بناءً على طلب المريض',
        ]));

        // 3. 12 future booked appointments over the next 7 days (skipping Fridays)
        $futureCursor = today()->addDay();
        for ($i = 0; $i < 12; $i++) {
            $targetDay = $futureCursor->copy()->addDays((int) floor($i / 2));
            if ($targetDay->isFriday()) {
                $targetDay = $targetDay->addDay();
            }

            $patient = $patients[23 + ($i % 12)];
            $type = $i % 3 === 0 ? AppointmentType::FollowUp : AppointmentType::Examination;

            Appointment::create([
                'patient_id' => $patient->id,
                'doctor_id' => $doctor?->id,
                'appointment_date' => $targetDay->toDateString(),
                'queue_number' => $this->nextQueueFor($targetDay),
                'type' => $type,
                'status' => AppointmentStatus::Booked,
                'source' => $i % 2 === 0 ? AppointmentSource::Online : AppointmentSource::Reception,
                'is_emergency' => false,
                'fee' => $type->defaultFee(),
                'is_paid' => false,
                'notes' => 'حجز مسبق خلال الأسبوع القادم',
            ]);
        }

        return [$pastAppointments, $todayAppointments];
    }

    /**
     * @param  array{complaint: string, diagnosis: string, advice: string, meds: array<int, array<int, string>>}  $scenario
     */
    private function createConsultationWithPrescription(Appointment $appointment, array $scenario, Carbon $timestamp): void
    {
        $consultation = Consultation::create([
            'appointment_id' => $appointment->id,
            'patient_id' => $appointment->patient_id,
            'vitals' => [
                'blood_pressure' => '125/80',
                'pulse' => 76,
                'temperature' => 36.9,
                'weight' => 75,
            ],
            'chief_complaint' => $scenario['complaint'],
            'diagnosis' => $scenario['diagnosis'],
            'internal_notes' => 'متابعة الحالة بعد أسبوعين عند الحاجة.',
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);

        $prescription = Prescription::create([
            'consultation_id' => $consultation->id,
            'patient_id' => $appointment->patient_id,
            'general_advice' => $scenario['advice'],
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);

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

    /**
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
    ): void {
        // 1. 10 closed CashShifts over last 14 days
        $closedShifts = collect();
        for ($i = 10; $i >= 1; $i--) {
            $shiftDay = today()->subDays($i + 1);
            $shift = CashShift::create([
                'user_id' => $receptionist?->id ?? Admin::firstOrFail()->id,
                'opened_at' => $shiftDay->copy()->setTime(15, 45),
                'closed_at' => $shiftDay->copy()->setTime(22, 15),
                'opening_balance' => 500.00,
                'expected_cash' => 500.00,
                'actual_cash' => 500.00,
                'difference' => 0.00,
                'status' => CashShiftStatus::Closed,
                'closing_notes' => 'تسليم الوردية اليومية ومطابقة العهدة.',
                'verified_by' => $accountant?->id,
            ]);
            $closedShifts->push($shift);
        }

        // 2. 1 open CashShift for today()
        $openShift = CashShift::create([
            'user_id' => $receptionist?->id ?? Admin::firstOrFail()->id,
            'opened_at' => today()->setTime(15, 30),
            'opening_balance' => 500.00,
            'expected_cash' => 500.00,
            'status' => CashShiftStatus::Open,
        ]);

        $paymentMethods = [PaymentMethod::Cash, PaymentMethod::Cash, PaymentMethod::Instapay, PaymentMethod::Card, PaymentMethod::Wallet];
        $examService = $services->get('SRV-EXAM');
        $ecgService = $services->get('SRV-ECG');
        $sonarService = $services->get('SRV-SONAR');
        $hba1cService = $services->get('SRV-HBA1C');
        $followService = $services->get('SRV-FOLLOW');
        $invoiceSequence = (int) Invoice::count();

        // 3. 40 Paid Invoices (32 across closed shifts + 8 for today's open shift)
        $paidSourceAppointments = $pastAppointments->take(32)->concat($todayAppointments->take(8))->values();

        foreach ($paidSourceAppointments as $idx => $appointment) {
            $isToday = $idx >= 32;
            /** @var CashShift $shift */
            $shift = $isToday ? $openShift : $closedShifts[$idx % $closedShifts->count()];
            $paidAt = $isToday
                ? now()->subMinutes(150 - (($idx - 32) * 15))
                : $shift->opened_at->copy()->addMinutes(40 + ($idx % 4) * 35);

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
            $discount = $idx % 6 === 0 ? 50.00 : 0.00;
            $total = round($subtotal - $discount, 2);
            $method = $paymentMethods[$idx % count($paymentMethods)];

            $invoice = Invoice::create([
                'invoice_number' => 'INV-'.now()->year.'-'.str_pad((string) (++$invoiceSequence), 5, '0', STR_PAD_LEFT),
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
                'created_by' => $receptionist?->id,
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
                'reference_number' => $method !== PaymentMethod::Cash ? 'REF-'.str_pad((string) ($idx + 1001), 6, '0', STR_PAD_LEFT) : null,
                'paid_at' => $paidAt,
                'received_by' => $receptionist?->id,
                'created_at' => $paidAt,
                'updated_at' => $paidAt,
            ]);
        }

        // 4. 6 Partially Paid Invoices (shows patient outstanding balance badges!)
        for ($i = 0; $i < 6; $i++) {
            /** @var Patient $patient */
            $patient = $patients[2 + $i];
            /** @var CashShift $shift */
            $shift = $i < 2 ? $openShift : $closedShifts[$i % $closedShifts->count()];
            $timestamp = $i < 2 ? now()->subMinutes(50 - ($i * 10)) : $shift->opened_at->copy()->addHours(2);
            $subtotal = 630.00; // Examination 350 + Sonar 280
            $paid = 350.00;
            $remaining = 280.00;
            $method = $i % 2 === 0 ? PaymentMethod::Cash : PaymentMethod::Instapay;

            $invoice = Invoice::create([
                'invoice_number' => 'INV-'.now()->year.'-'.str_pad((string) (++$invoiceSequence), 5, '0', STR_PAD_LEFT),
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
                'created_by' => $receptionist?->id,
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
                'received_by' => $receptionist?->id,
                'notes' => 'دفعة أولى — المتبقي يُسدّد في الزيارة القادمة',
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
        }

        // 5. 2 Refunded Invoices
        for ($i = 0; $i < 2; $i++) {
            /** @var Patient $patient */
            $patient = $patients[10 + $i];
            /** @var CashShift $shift */
            $shift = $i === 0 ? $openShift : $closedShifts[0];
            $timestamp = $i === 0 ? now()->subMinutes(25) : $shift->opened_at->copy()->addHours(3);

            $invoice = Invoice::create([
                'invoice_number' => 'INV-'.now()->year.'-'.str_pad((string) (++$invoiceSequence), 5, '0', STR_PAD_LEFT),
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
                'created_by' => $receptionist?->id,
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
                'received_by' => $receptionist?->id,
            ]);

            Payment::create([
                'invoice_id' => $invoice->id,
                'cash_shift_id' => $shift->id,
                'type' => PaymentType::Refund,
                'amount' => 280.00,
                'payment_method' => PaymentMethod::Cash,
                'paid_at' => $timestamp,
                'received_by' => $accountant?->id ?? $receptionist?->id,
                'reason' => 'تأجيل فحص السونار لعدم الصيام الكافي',
                'notes' => 'مرتجع: تأجيل فحص السونار لعدم الصيام الكافي',
            ]);
        }

        // 6. 18 Realistic Clinic Expenses
        $expensesSpec = [
            ['cat' => ExpenseCategory::MedicalSupplies, 'title' => 'شراء شرائط قياس سكر وجهاز ضغط', 'amount' => 420.00, 'method' => ExpensePaymentMethod::Cash, 'today' => true],
            ['cat' => ExpenseCategory::Hospitality, 'title' => 'مياه معدنية وضيافة صالة الانتظار', 'amount' => 95.00, 'method' => ExpensePaymentMethod::Cash, 'today' => true],
            ['cat' => ExpenseCategory::MedicalSupplies, 'title' => 'قفازات طبية ومطهرات وكحول 70%', 'amount' => 310.00, 'method' => ExpensePaymentMethod::Cash, 'days_ago' => 2],
            ['cat' => ExpenseCategory::Utilities, 'title' => 'فاتورة إنترنت فايبر العيادة الشهري', 'amount' => 450.00, 'method' => ExpensePaymentMethod::Transfer, 'days_ago' => 3],
            ['cat' => ExpenseCategory::Maintenance, 'title' => 'صيانة وتنظيف تكييف غرفة الكشف', 'amount' => 350.00, 'method' => ExpensePaymentMethod::Cash, 'days_ago' => 4],
            ['cat' => ExpenseCategory::MedicalSupplies, 'title' => 'ورق حراري لجهاز رسم القلب ECG', 'amount' => 260.00, 'method' => ExpensePaymentMethod::Cash, 'days_ago' => 5],
            ['cat' => ExpenseCategory::Hospitality, 'title' => 'أكواب ورقية ومستلزمات ضيافة', 'amount' => 115.00, 'method' => ExpensePaymentMethod::Cash, 'days_ago' => 6],
            ['cat' => ExpenseCategory::Utilities, 'title' => 'فاتورة كهرباء العيادة الشهرية', 'amount' => 890.00, 'method' => ExpensePaymentMethod::Transfer, 'days_ago' => 7],
            ['cat' => ExpenseCategory::MedicalSupplies, 'title' => 'جل سونار ومناديل طبية معقمة', 'amount' => 240.00, 'method' => ExpensePaymentMethod::Cash, 'days_ago' => 8],
            ['cat' => ExpenseCategory::Maintenance, 'title' => 'تعبئة حبر طابعة الروشتات والفواتير', 'amount' => 180.00, 'method' => ExpensePaymentMethod::Cash, 'days_ago' => 9],
            ['cat' => ExpenseCategory::Other, 'title' => 'ورق طباعة A5 للروشتات والإيصالات', 'amount' => 220.00, 'method' => ExpensePaymentMethod::Cash, 'days_ago' => 10],
            ['cat' => ExpenseCategory::Salaries, 'title' => 'سلفة أسبوعية لطاقم التمريض', 'amount' => 1200.00, 'method' => ExpensePaymentMethod::Transfer, 'days_ago' => 11],
            ['cat' => ExpenseCategory::Hospitality, 'title' => 'مواد نظافة وتعقيم يومي للعيادة', 'amount' => 165.00, 'method' => ExpensePaymentMethod::Cash, 'days_ago' => 12],
            ['cat' => ExpenseCategory::MedicalSupplies, 'title' => 'سرنجات وماسك جلسات بخار للأطفال', 'amount' => 190.00, 'method' => ExpensePaymentMethod::Cash, 'days_ago' => 14],
            ['cat' => ExpenseCategory::Utilities, 'title' => 'فاتورة المياه والخط الأرضي', 'amount' => 210.00, 'method' => ExpensePaymentMethod::Transfer, 'days_ago' => 16],
            ['cat' => ExpenseCategory::Maintenance, 'title' => 'صيانة شاشة تلفزيون صالة الانتظار', 'amount' => 275.00, 'method' => ExpensePaymentMethod::Cash, 'days_ago' => 18],
            ['cat' => ExpenseCategory::Salaries, 'title' => 'مكافأة أداء لفريق الاستقبال', 'amount' => 600.00, 'method' => ExpensePaymentMethod::Transfer, 'days_ago' => 20],
            ['cat' => ExpenseCategory::Other, 'title' => 'مطبوعات كروت العيادة وملفات المرضى', 'amount' => 380.00, 'method' => ExpensePaymentMethod::Transfer, 'days_ago' => 22],
        ];

        foreach ($expensesSpec as $idx => $spec) {
            $isToday = ! empty($spec['today']);
            $expenseDate = $isToday ? today() : today()->subDays($spec['days_ago']);
            $shiftId = null;

            if ($spec['method'] === ExpensePaymentMethod::Cash) {
                $shiftId = $isToday
                    ? $openShift->id
                    : $closedShifts[$idx % $closedShifts->count()]->id;
            }

            Expense::create([
                'cash_shift_id' => $shiftId,
                'category' => $spec['cat'],
                'title' => $spec['title'],
                'amount' => $spec['amount'],
                'payment_method' => $spec['method'],
                'expense_date' => $expenseDate->toDateString(),
                'notes' => 'مصروف تشغيلي موثق بفاتورة',
                'created_by' => $receptionist?->id,
            ]);
        }

        // 7. Mathematically reconcile all 10 closed shifts (8 exact match, 1 shortage -25, 1 overage +15)
        foreach ($closedShifts->values() as $idx => $shift) {
            $expected = $shift->calculateExpectedCash();
            $targetDiff = match ($idx) {
                2 => -25.00,
                7 => 15.00,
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

        // Refresh today's open shift expected_cash
        $openShift->update([
            'expected_cash' => $openShift->calculateExpectedCash(),
        ]);
    }

    /**
     * @param  Collection<int, Patient>  $patients
     * @param  Collection<int, Appointment>  $pastAppointments
     * @param  Collection<int, Appointment>  $todayAppointments
     */
    private function seedWhatsappLogs(
        Collection $patients,
        Collection $pastAppointments,
        Collection $todayAppointments,
        ?Admin $receptionist,
    ): void {
        $allAppointments = $todayAppointments->concat($pastAppointments)->values();
        $types = [
            WhatsappMessageType::BookingConfirmation,
            WhatsappMessageType::AppointmentReminder,
            WhatsappMessageType::QueueTurnAlert,
            WhatsappMessageType::PrescriptionReady,
        ];

        for ($i = 0; $i < 25; $i++) {
            /** @var Patient $patient */
            $patient = $patients[$i % $patients->count()];
            $appointment = $allAppointments[$i % $allAppointments->count()] ?? null;
            $type = $types[$i % count($types)];

            // 16 sent, 5 skipped, 4 failed (for retry demo!)
            $status = match (true) {
                $i < 16 => WhatsappLogStatus::Sent,
                $i < 21 => WhatsappLogStatus::Skipped,
                default => WhatsappLogStatus::Failed,
            };

            $formattedPhone = '2'.$patient->phone;

            WhatsappLog::create([
                'patient_id' => $patient->id,
                'appointment_id' => $appointment?->id,
                'recipient_phone' => $formattedPhone,
                'template_name' => $type->value,
                'message_type' => $type,
                'payload' => [
                    'language' => 'ar',
                    'clinic_name' => 'عيادة د. أحمد المنصوري',
                ],
                'status' => $status,
                'meta_message_id' => $status === WhatsappLogStatus::Sent ? 'wamid.DEMO_'.str_pad((string) ($i + 1), 6, '0', STR_PAD_LEFT) : null,
                'error_message' => match ($status) {
                    WhatsappLogStatus::Failed => 'Meta API (#131026) Message undeliverable — يُرجى التحقق من تفعيل واتساب على الرقم وإعادة المحاولة.',
                    WhatsappLogStatus::Skipped => 'تكامل واتساب معطّل حالياً (WHATSAPP_ENABLED=false).',
                    default => null,
                },
                'sent_at' => $status === WhatsappLogStatus::Sent ? now()->subHours($i + 1) : null,
                'triggered_by' => $receptionist?->id,
            ]);
        }
    }

    private function nextQueueFor(Carbon $date): int
    {
        $key = $date->toDateString();
        $this->queueCounters[$key] = ($this->queueCounters[$key] ?? 0) + 1;

        return $this->queueCounters[$key];
    }

    private function buildMinimalPdf(string $label): string
    {
        $safe = preg_replace('/[^\x20-\x7E]/', '', $label) ?: 'Dr.Code Medical Attachment';

        return "%PDF-1.4\n1 0 obj<< /Type /Catalog /Pages 2 0 R >>endobj\n2 0 obj<< /Type /Pages /Kids [3 0 R] /Count 1 >>endobj\n3 0 obj<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 144] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>endobj\n4 0 obj<< /Length ".(strlen($safe) + 44)." >>stream\nBT /F1 12 Tf 20 80 Td ({$safe}) Tj ET\nendstream\nendobj\n5 0 obj<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>endobj\nxref\n0 6\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \n0000000241 00000 n \n0000000360 00000 n \ntrailer<< /Size 6 /Root 1 0 R >>\nstartxref\n430\n%%EOF";
    }
}
