<?php

namespace App\Filament\Pages;

use App\Models\Admin;
use App\Services\Settings\ClinicSettingsService;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class ManageClinicSettings extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'إعدادات العيادة والأسعار';

    protected static ?string $title = 'إعدادات العيادة والطبيب والأسعار';

    protected static string|UnitEnum|null $navigationGroup = 'إعدادات العيادة';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.manage-clinic-settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = auth('admin')->user();

        return $user instanceof Admin && $user->hasRole('super_admin');
    }

    public function mount(ClinicSettingsService $settingsService): void
    {
        $settings = $settingsService->get();

        $this->form->fill([
            'clinic_name' => $settings->clinic_name,
            'doctor_name' => $settings->doctor_name,
            'doctor_specialty' => $settings->doctor_specialty,
            'doctor_qualifications' => $settings->doctor_qualifications,
            'phone' => $settings->phone,
            'address' => $settings->address,
            'logo_path' => $settings->logo_path,
            'consultation_fee' => (float) $settings->consultation_fee,
            'follow_up_fee' => (float) $settings->follow_up_fee,
            'urgent_consultation_fee' => (float) $settings->urgent_consultation_fee,
            'working_hours_label' => $settings->working_hours_label,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('هوية العيادة والطبيب (تظهر في الروشتات والفواتير وبوابة الحجز)')
                    ->columns(2)
                    ->schema([
                        TextInput::make('clinic_name')
                            ->label('اسم العيادة')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('doctor_name')
                            ->label('اسم الطبيب ولقبه العلمي')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('doctor_specialty')
                            ->label('التخصص الطبي الدقيق')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('doctor_qualifications')
                            ->label('الدرجة العلمية / الزمالة (تظهر في ترويسة الروشتة)')
                            ->maxLength(255),

                        TextInput::make('phone')
                            ->label('رقم هاتف الحجز والاستعلام')
                            ->tel()
                            ->maxLength(50),

                        TextInput::make('working_hours_label')
                            ->label('نص مواعيد العمل المعروض (اتركه فارغاً للتوليد التلقائي من جدول العمل)')
                            ->placeholder('السبت – الخميس | 04:00 م – 10:00 م')
                            ->maxLength(255),

                        TextInput::make('address')
                            ->label('عنوان العيادة التفصيلي')
                            ->maxLength(255)
                            ->columnSpanFull(),

                        FileUpload::make('logo_path')
                            ->label('شعار العيادة (اختياري)')
                            ->disk('public')
                            ->directory('clinic-logo')
                            ->image()
                            ->maxSize(2048)
                            ->columnSpanFull(),
                    ]),

                Section::make('الأسعار الافتراضية للكشف والمتابعة')
                    ->columns(3)
                    ->schema([
                        TextInput::make('consultation_fee')
                            ->label('سعر الكشف الجديد')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('EGP')
                            ->required(),

                        TextInput::make('follow_up_fee')
                            ->label('سعر الإعادة / المتابعة')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('EGP')
                            ->required(),

                        TextInput::make('urgent_consultation_fee')
                            ->label('سعر الاستشارة / الطوارئ')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('EGP')
                            ->required(),
                    ]),
            ]);
    }

    public function save(ClinicSettingsService $settingsService): void
    {
        $validated = $this->form->getState();

        $settingsService->update($validated);

        Notification::make()
            ->title('تم حفظ إعدادات العيادة بنجاح')
            ->body('تم تحديث بيانات الروشتة والفواتير وبوابة الحجز العام والأسعار الافتراضية.')
            ->success()
            ->send();
    }
}
