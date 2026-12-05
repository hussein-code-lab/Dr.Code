<?php

namespace App\Filament\Resources\Consultations\Schemas;

use App\Actions\Medical\ApplyPrescriptionTemplateAction;
use App\Models\Consultation;
use App\Models\Medicine;
use App\Models\PrescriptionTemplate;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class ConsultationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Placeholder::make('clinical_alert_banner')
                    ->hiddenLabel()
                    ->visible(fn (?Consultation $record): bool => (bool) $record?->patient?->hasClinicalAlerts())
                    ->content(fn (?Consultation $record) => $record?->patient
                        ? view('filament.components.clinical-alert-banner', ['patient' => $record->patient])
                        : null)
                    ->columnSpanFull(),

                Section::make('تطبيق قالب روشتة وتشخيص سريع (Macro)')
                    ->collapsible()
                    ->schema([
                        Select::make('prescription_template_id')
                            ->label('تطبيق قالب روشتة جاهز')
                            ->placeholder('اختر بروتوكولاً جاهزاً لملء التشخيص والأدوية فوراً...')
                            ->options(fn (): array => PrescriptionTemplate::query()
                                ->where('is_active', true)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->live()
                            ->dehydrated(false)
                            ->afterStateUpdated(function (Set $set, ?int $state): void {
                                if (! $state) {
                                    return;
                                }

                                $applied = app(ApplyPrescriptionTemplateAction::class)->execute($state);

                                if (filled($applied['diagnosis'])) {
                                    $set('diagnosis', $applied['diagnosis']);
                                }

                                if (filled($applied['clinical_notes'])) {
                                    $set('internal_notes', $applied['clinical_notes']);
                                }

                                if (filled($applied['general_advice'])) {
                                    $set('prescription.general_advice', $applied['general_advice']);
                                }

                                if (! empty($applied['items'])) {
                                    $set('prescription.items', $applied['items']);
                                }

                                Notification::make()
                                    ->title("تم تطبيق قالب: {$applied['template_name']}")
                                    ->body('يمكنك تعديل أي دواء أو جرعة قبل الحفظ النهائي.')
                                    ->success()
                                    ->send();
                            }),
                    ])
                    ->columnSpanFull(),

                Tabs::make('تفاصيل الكشف الطبي والروشتة')
                    ->tabs([
                        Tab::make('الفحص السريري')
                            ->icon('heroicon-m-heart')
                            ->schema([
                                Section::make('العلامات الحيوية (Vitals)')
                                    ->columns(3)
                                    ->collapsible()
                                    ->schema([
                                        TextInput::make('vitals.blood_pressure')
                                            ->label('ضغط الدم')
                                            ->placeholder('120/80'),

                                        TextInput::make('vitals.pulse')
                                            ->label('النبض (bpm)')
                                            ->numeric()
                                            ->placeholder('75'),

                                        TextInput::make('vitals.temperature')
                                            ->label('الحرارة (°C)')
                                            ->numeric()
                                            ->step(0.1)
                                            ->placeholder('37.0'),

                                        TextInput::make('vitals.weight')
                                            ->label('الوزن (kg)')
                                            ->numeric()
                                            ->step(0.1)
                                            ->placeholder('70'),

                                        TextInput::make('vitals.blood_sugar')
                                            ->label('سكر الدم (mg/dL)')
                                            ->numeric()
                                            ->placeholder('110'),

                                        TextInput::make('vitals.oxygen_saturation')
                                            ->label('نسبة الأكسجين SpO2 (%)')
                                            ->numeric()
                                            ->placeholder('98'),
                                    ]),

                                Textarea::make('chief_complaint')
                                    ->label('شكوى المريض والأعراض')
                                    ->required()
                                    ->rows(3),

                                Textarea::make('diagnosis')
                                    ->label('التشخيص الطبي')
                                    ->required()
                                    ->rows(3),

                                Textarea::make('internal_notes')
                                    ->label('ملاحظات الطبيب السرية')
                                    ->rows(2),
                            ]),

                        Tab::make('الروشتة الطبية (Rx)')
                            ->icon('heroicon-m-document-text')
                            ->schema([
                                Group::make()
                                    ->relationship('prescription')
                                    ->schema([
                                        Textarea::make('general_advice')
                                            ->label('نصائح وإرشادات عامة للمريض')
                                            ->rows(2)
                                            ->placeholder('مثال: راحة، الإكثار من السوائل...'),

                                        Repeater::make('items')
                                            ->label('قائمة الأدوية')
                                            ->relationship('items')
                                            ->columns(12)
                                            ->addActionLabel('إضافة دواء للروشتة')
                                            ->schema([
                                                Select::make('medicine_id')
                                                    ->label('اختيار من الأدوية السريعة')
                                                    ->options(fn (): array => Medicine::query()->orderBy('trade_name')->pluck('trade_name', 'id')->all())
                                                    ->searchable()
                                                    ->live()
                                                    ->dehydrated(false)
                                                    ->columnSpan(4)
                                                    ->afterStateUpdated(function (Get $get, Set $set, ?int $state): void {
                                                        if (! $state) {
                                                            return;
                                                        }

                                                        $medicine = Medicine::find($state);
                                                        if ($medicine) {
                                                            $set('medicine_name', $medicine->trade_name);
                                                            $set('dosage', $medicine->default_dosage ?? 'قرص');
                                                            $set('instructions', $medicine->default_instructions);
                                                        }
                                                    }),

                                                TextInput::make('medicine_name')
                                                    ->label('اسم الدواء')
                                                    ->required()
                                                    ->columnSpan(4),

                                                TextInput::make('dosage')
                                                    ->label('الجرعة')
                                                    ->placeholder('قرص / 5 مل')
                                                    ->required()
                                                    ->columnSpan(2),

                                                TextInput::make('frequency')
                                                    ->label('التكرار')
                                                    ->placeholder('كل 8 ساعات')
                                                    ->required()
                                                    ->columnSpan(2),

                                                TextInput::make('duration')
                                                    ->label('المدة')
                                                    ->placeholder('5 أيام')
                                                    ->required()
                                                    ->columnSpan(3),

                                                TextInput::make('instructions')
                                                    ->label('تعليمات التناول')
                                                    ->placeholder('بعد الأكل')
                                                    ->columnSpan(9),
                                            ])
                                            ->defaultItems(1),
                                    ]),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
