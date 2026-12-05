<?php

namespace App\Filament\Resources\Shared\RelationManagers;

use App\Actions\Medical\UploadMedicalAttachmentAction;
use App\Enums\MedicalAttachmentType;
use App\Models\Admin;
use App\Models\Consultation;
use App\Models\MedicalAttachment;
use App\Models\Patient;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MedicalAttachmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'medicalAttachments';

    protected static ?string $title = 'التحاليل والأشعة والمرفقات الطبية';

    protected static ?string $modelLabel = 'مرفق طبي';

    protected static ?string $pluralModelLabel = 'المرفقات الطبية';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $user = auth('admin')->user();

        return $user instanceof Admin && $user->can('view_any_medical_attachment');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('type')
                    ->label('نوع المرفق')
                    ->options(MedicalAttachmentType::class)
                    ->default(MedicalAttachmentType::LabTest)
                    ->required(),

                TextInput::make('title')
                    ->label('عنوان التحليل / الأشعة')
                    ->placeholder('مثال: صورة دم كاملة CBC أو أشعة مقطعية على الصدر')
                    ->required()
                    ->maxLength(255),

                DatePicker::make('test_date')
                    ->label('تاريخ الفحص')
                    ->default(today())
                    ->required(),

                TextInput::make('lab_or_center_name')
                    ->label('اسم المعمل / مركز الأشعة')
                    ->maxLength(255),

                Toggle::make('is_abnormal')
                    ->label('نتيجة غير طبيعية (تستدعي الانتباه)')
                    ->default(false)
                    ->columnSpanFull(),

                Textarea::make('result_summary')
                    ->label('ملخص النتيجة (للمقارنة السريعة بين الزيارات)')
                    ->rows(3)
                    ->columnSpanFull(),

                FileUpload::make('file_path')
                    ->label('الملف المرفق (PDF أو صورة حتى 10MB)')
                    ->disk('local')
                    ->directory(fn (): string => 'medical-attachments/'.$this->resolvePatient()->id)
                    ->acceptedFileTypes(UploadMedicalAttachmentAction::ALLOWED_MIME_TYPES)
                    ->maxSize(10240)
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->hiddenOn('edit')
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('test_date', 'desc')
            ->columns([
                TextColumn::make('test_date')
                    ->label('تاريخ الفحص')
                    ->date('Y-m-d')
                    ->sortable(),

                TextColumn::make('type')
                    ->label('النوع')
                    ->badge()
                    ->sortable(),

                TextColumn::make('title')
                    ->label('العنوان')
                    ->weight('bold')
                    ->searchable()
                    ->description(fn (MedicalAttachment $record): ?string => $record->lab_or_center_name),

                TextColumn::make('is_abnormal')
                    ->label('التقييم')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'نتيجة غير طبيعية' : 'طبيعي')
                    ->color(fn (bool $state): string => $state ? 'danger' : 'success'),

                TextColumn::make('result_summary')
                    ->label('ملخص النتيجة')
                    ->limit(40)
                    ->tooltip(fn (MedicalAttachment $record): ?string => $record->result_summary)
                    ->placeholder('—'),

                IconColumn::make('file_size')
                    ->label('الحجم')
                    ->icon('heroicon-o-paper-clip')
                    ->tooltip(fn (MedicalAttachment $record): string => "{$record->file_name} ({$record->formattedFileSize()})"),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('نوع المرفق')
                    ->options(MedicalAttachmentType::class),

                TernaryFilter::make('is_abnormal')
                    ->label('حالة النتيجة')
                    ->trueLabel('نتائج غير طبيعية فقط')
                    ->falseLabel('نتائج طبيعية فقط'),

                Filter::make('test_date')
                    ->label('تاريخ الفحص')
                    ->form([
                        DatePicker::make('from')->label('من تاريخ'),
                        DatePicker::make('until')->label('إلى تاريخ'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date): Builder => $q->whereDate('test_date', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date): Builder => $q->whereDate('test_date', '<=', $date));
                    }),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('رفع تحليل / أشعة جديد')
                    ->using(function (array $data): Model {
                        $patient = $this->resolvePatient();
                        $owner = $this->getOwnerRecord();

                        if ($owner instanceof Consultation) {
                            $data['consultation_id'] = $owner->id;
                        }

                        return app(UploadMedicalAttachmentAction::class)->execute(
                            patient: $patient,
                            file: (string) $data['file_path'],
                            data: $data,
                        );
                    }),
            ])
            ->recordActions([
                Action::make('preview')
                    ->label('معاينة')
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->url(fn (MedicalAttachment $record): string => route('medical-attachments.view', $record))
                    ->openUrlInNewTab(),

                Action::make('download')
                    ->label('تحميل')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->url(fn (MedicalAttachment $record): string => route('medical-attachments.download', $record)),

                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    private function resolvePatient(): Patient
    {
        $owner = $this->getOwnerRecord();

        if ($owner instanceof Consultation) {
            return $owner->patient;
        }

        /** @var Patient $owner */
        return $owner;
    }
}
