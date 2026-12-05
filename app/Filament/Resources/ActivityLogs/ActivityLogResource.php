<?php

namespace App\Filament\Resources\ActivityLogs;

use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Filament\Resources\ActivityLogs\Pages\ViewActivityLog;
use App\Models\Admin;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;
use UnitEnum;

class ActivityLogResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $navigationLabel = 'سجل المراجعة والأنشطة';

    protected static ?string $modelLabel = 'سجل نشاط';

    protected static ?string $pluralModelLabel = 'سجل المراجعة والأنشطة';

    protected static string|UnitEnum|null $navigationGroup = 'الإدارة والأمان';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        $user = auth('admin')->user();

        return $user instanceof Admin && $user->hasRole('super_admin');
    }

    public static function canView(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('تفاصيل العملية')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('log_name')
                            ->label('نوع السجل')
                            ->badge()
                            ->formatStateUsing(fn (?string $state): string => static::formatLogName($state)),

                        TextEntry::make('event')
                            ->label('نوع الحدث')
                            ->badge()
                            ->color(fn (?string $state): string => static::eventColor($state))
                            ->formatStateUsing(fn (?string $state): string => static::formatEvent($state)),

                        TextEntry::make('description')
                            ->label('الوصف')
                            ->columnSpanFull(),

                        TextEntry::make('causer.name')
                            ->label('المنفذ')
                            ->placeholder('النظام'),

                        TextEntry::make('subject_id')
                            ->label('رقم السجل المتأثر')
                            ->prefix('#')
                            ->placeholder('—'),

                        TextEntry::make('created_at')
                            ->label('التاريخ والوقت')
                            ->dateTime('Y-m-d h:i:s A'),
                    ]),

                Section::make('التغييرات المسجلة')
                    ->columns(2)
                    ->schema([
                        KeyValueEntry::make('old_values')
                            ->label('القيم القديمة')
                            ->state(fn (Activity $record): array => static::stringifyArray($record->attribute_changes?->get('old', []) ?? [])),

                        KeyValueEntry::make('new_values')
                            ->label('القيم الجديدة')
                            ->state(fn (Activity $record): array => static::stringifyArray($record->attribute_changes?->get('attributes', []) ?? [])),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),

                TextColumn::make('log_name')
                    ->label('نوع السجل')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => static::formatLogName($state))
                    ->sortable(),

                TextColumn::make('event')
                    ->label('الحدث')
                    ->badge()
                    ->color(fn (?string $state): string => static::eventColor($state))
                    ->formatStateUsing(fn (?string $state): string => static::formatEvent($state)),

                TextColumn::make('description')
                    ->label('الوصف')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('subject_id')
                    ->label('معرف السجل')
                    ->prefix('#')
                    ->placeholder('—'),

                TextColumn::make('causer.name')
                    ->label('المستخدم المنفذ')
                    ->placeholder('النظام')
                    ->searchable(),

                TextColumn::make('created_at')
                    ->label('التاريخ والوقت')
                    ->dateTime('Y-m-d h:i A')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('log_name')
                    ->label('نوع السجل')
                    ->options([
                        'invoice' => 'الفواتير',
                        'invoice_item' => 'بنود الفواتير',
                        'payment' => 'الدفعات',
                        'expense' => 'المصروفات',
                        'cash_shift' => 'ورديات الخزينة',
                        'appointment' => 'المواعيد',
                        'prescription' => 'الروشتات',
                        'patient' => 'التنبيهات الطبية للمرضى',
                        'patient_vitals' => 'العلامات الحيوية',
                        'prescription_template' => 'قوالب الروشتات',
                        'medical_attachment' => 'المرفقات الطبية',
                        'whatsapp_log' => 'رسائل واتساب',
                        'admin' => 'حسابات الموظفين',
                        'clinic_settings' => 'إعدادات العيادة',
                    ]),

                SelectFilter::make('event')
                    ->label('الحدث')
                    ->options([
                        'created' => 'إنشاء',
                        'updated' => 'تعديل',
                        'deleted' => 'حذف',
                    ]),

                SelectFilter::make('causer_id')
                    ->label('المستخدم المنفذ')
                    ->options(fn (): array => Admin::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(function (Builder $query, array $data): Builder {
                        if (blank($data['value'] ?? null)) {
                            return $query;
                        }

                        return $query
                            ->where('causer_type', Admin::class)
                            ->where('causer_id', $data['value']);
                    }),

                Filter::make('created_at')
                    ->label('نطاق التاريخ')
                    ->form([
                        DatePicker::make('from')->label('من تاريخ'),
                        DatePicker::make('until')->label('إلى تاريخ'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date): Builder => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date): Builder => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->recordActions([
                ViewAction::make()->label('عرض التفاصيل'),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivityLogs::route('/'),
            'view' => ViewActivityLog::route('/{record}'),
        ];
    }

    public static function formatLogName(?string $logName): string
    {
        return match ($logName) {
            'invoice' => 'فاتورة',
            'invoice_item' => 'بند فاتورة',
            'payment' => 'دفعة مالية',
            'expense' => 'مصروف',
            'cash_shift' => 'وردية خزينة',
            'appointment' => 'موعد',
            'prescription' => 'روشتة طبية',
            'patient' => 'ملف طبي لمريض',
            'patient_vitals' => 'علامات حيوية',
            'prescription_template' => 'قالب روشتة',
            'medical_attachment' => 'مرفق طبي',
            'whatsapp_log' => 'رسالة واتساب',
            'admin' => 'حساب موظف',
            'clinic_settings' => 'إعدادات العيادة',
            default => $logName ?? 'عام',
        };
    }

    public static function formatEvent(?string $event): string
    {
        return match ($event) {
            'created' => 'إنشاء',
            'updated' => 'تعديل',
            'deleted' => 'حذف',
            default => $event ?? '—',
        };
    }

    public static function eventColor(?string $event): string
    {
        return match ($event) {
            'created' => 'success',
            'updated' => 'warning',
            'deleted' => 'danger',
            default => 'gray',
        };
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, string>
     */
    private static function stringifyArray(array $values): array
    {
        $result = [];

        foreach ($values as $key => $value) {
            $result[(string) $key] = match (true) {
                is_null($value) => '—',
                is_bool($value) => $value ? 'نعم' : 'لا',
                is_array($value) => (string) json_encode($value, JSON_UNESCAPED_UNICODE),
                default => (string) $value,
            };
        }

        return $result;
    }
}
