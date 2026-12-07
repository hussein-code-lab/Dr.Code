<?php

namespace App\Filament\Resources\Patients\RelationManagers;

use App\Filament\Resources\Appointments\AppointmentResource;
use App\Models\Admin;
use App\Models\Appointment;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AppointmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'appointments';

    protected static ?string $title = 'سجل المواعيد والزيارات';

    protected static ?string $modelLabel = 'موعد';

    protected static ?string $pluralModelLabel = 'المواعيد';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $user = auth('admin')->user();

        return $user instanceof Admin && ($user->can('view_any_appointment') || $user->can('view_patient'));
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('service'))
            ->defaultSort('appointment_date', 'desc')
            ->columns([
                TextColumn::make('appointment_date')
                    ->label('تاريخ الموعد')
                    ->date('Y-m-d')
                    ->sortable(),

                TextColumn::make('queue_number')
                    ->label('الدور')
                    ->prefix('#')
                    ->badge()
                    ->color('primary'),

                TextColumn::make('type')
                    ->label('النوع / الخدمة')
                    ->badge()
                    ->description(fn (Appointment $record): ?string => $record->service?->name),

                TextColumn::make('source')
                    ->label('المصدر')
                    ->badge(),

                IconColumn::make('is_emergency')
                    ->label('طوارئ')
                    ->boolean()
                    ->trueIcon('heroicon-m-exclamation-triangle')
                    ->trueColor('danger')
                    ->falseIcon('heroicon-m-minus')
                    ->falseColor('gray'),

                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge(),

                TextColumn::make('fee')
                    ->label('القيمة')
                    ->money('EGP'),

                IconColumn::make('is_paid')
                    ->label('مدفوع')
                    ->boolean(),
            ])
            ->recordActions([
                Action::make('viewAppointment')
                    ->label('عرض الموعد')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->visible(function (Appointment $record): bool {
                        $user = auth('admin')->user();

                        return $user instanceof Admin && $user->can('view', $record);
                    })
                    ->url(fn (Appointment $record): string => AppointmentResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
