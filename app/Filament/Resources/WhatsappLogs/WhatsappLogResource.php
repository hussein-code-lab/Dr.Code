<?php

namespace App\Filament\Resources\WhatsappLogs;

use App\Actions\Communication\RetryWhatsappLogAction;
use App\Enums\WhatsappLogStatus;
use App\Enums\WhatsappMessageType;
use App\Filament\Resources\WhatsappLogs\Pages\ListWhatsappLogs;
use App\Filament\Resources\WhatsappLogs\Pages\ViewWhatsappLog;
use App\Models\Admin;
use App\Models\WhatsappLog;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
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
use UnitEnum;

class WhatsappLogResource extends Resource
{
    protected static ?string $model = WhatsappLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'سجل رسائل واتساب';

    protected static ?string $modelLabel = 'رسالة واتساب';

    protected static ?string $pluralModelLabel = 'سجل مراسلات واتساب (Meta API)';

    protected static string|UnitEnum|null $navigationGroup = 'الإدارة والأمان';

    protected static ?int $navigationSort = 2;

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
                Section::make('تفاصيل الرسالة')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('recipient_phone')
                            ->label('رقم الهاتف (E.164)'),

                        TextEntry::make('patient.name')
                            ->label('المريض')
                            ->placeholder('—'),

                        TextEntry::make('message_type')
                            ->label('نوع الرسالة')
                            ->badge(),

                        TextEntry::make('status')
                            ->label('الحالة')
                            ->badge(),

                        TextEntry::make('template_name')
                            ->label('اسم القالب في Meta'),

                        TextEntry::make('meta_message_id')
                            ->label('معرّف رسالة Meta')
                            ->placeholder('—'),

                        TextEntry::make('sent_at')
                            ->label('وقت الإرسال')
                            ->dateTime('Y-m-d h:i A')
                            ->placeholder('—'),

                        TextEntry::make('triggeredBy.name')
                            ->label('بواسطة')
                            ->placeholder('النظام التلقائي'),

                        TextEntry::make('error_message')
                            ->label('رسالة الخطأ / السبب')
                            ->placeholder('لا يوجد')
                            ->columnSpanFull(),

                        TextEntry::make('payload_preview')
                            ->label('تفاصيل الطلب')
                            ->state(function (WhatsappLog $record): string {
                                $user = auth('admin')->user();
                                $canSeePrescription = $user instanceof Admin && ($user->hasRole('super_admin') || $user->can('view_any_prescription'));

                                if ($record->message_type === WhatsappMessageType::PrescriptionReady && ! $canSeePrescription) {
                                    return 'محتوى الروشتة محجوب لحماية الخصوصية الطبية.';
                                }

                                return (string) json_encode($record->payload ?? [], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
                            })
                            ->columnSpanFull(),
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

                TextColumn::make('patient.name')
                    ->label('المريض')
                    ->placeholder('—')
                    ->searchable(),

                TextColumn::make('recipient_phone')
                    ->label('رقم الواتساب')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('message_type')
                    ->label('نوع الرسالة')
                    ->badge(),

                TextColumn::make('template_name')
                    ->label('القالب')
                    ->toggleable(),

                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge(),

                TextColumn::make('error_message')
                    ->label('ملاحظة / خطأ')
                    ->limit(35)
                    ->placeholder('—')
                    ->tooltip(fn (WhatsappLog $record): ?string => $record->error_message),

                TextColumn::make('sent_at')
                    ->label('وقت الإرسال')
                    ->dateTime('d/m/Y h:i A')
                    ->placeholder('—')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(WhatsappLogStatus::class),

                SelectFilter::make('message_type')
                    ->label('نوع الرسالة')
                    ->options(WhatsappMessageType::class),

                Filter::make('created_at')
                    ->label('التاريخ')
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
                Action::make('retry')
                    ->label('إعادة المحاولة')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(function (WhatsappLog $record): bool {
                        $user = auth('admin')->user();

                        return in_array($record->status, [WhatsappLogStatus::Failed, WhatsappLogStatus::Skipped], true)
                            && $user instanceof Admin
                            && $user->can('retry', $record);
                    })
                    ->action(function (WhatsappLog $record): void {
                        app(RetryWhatsappLogAction::class)->execute($record, auth('admin')->id());

                        Notification::make()
                            ->title('تمت إعادة جدولة إرسال الرسالة')
                            ->success()
                            ->send();
                    }),

                ViewAction::make()->label('عرض'),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWhatsappLogs::route('/'),
            'view' => ViewWhatsappLog::route('/{record}'),
        ];
    }
}
