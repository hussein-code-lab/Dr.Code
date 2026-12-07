<?php

namespace App\Filament\Resources\Patients\Tables;

use App\Enums\Gender;
use App\Filament\Resources\Patients\PatientResource;
use App\Models\Patient;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PatientsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->recordUrl(fn (Patient $record): string => PatientResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('code')
                    ->label('الكود')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->label('الاسم')
                    ->searchable()
                    ->weight('bold'),

                TextColumn::make('phone')
                    ->label('الهاتف')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('gender')
                    ->label('النوع')
                    ->badge(),

                TextColumn::make('blood_group')
                    ->label('الفصيلة')
                    ->badge()
                    ->color('danger'),

                TextColumn::make('outstanding_balance')
                    ->label('المديونية')
                    ->state(fn (Patient $record): float => $record->outstandingBalance())
                    ->money('EGP')
                    ->badge()
                    ->color(fn (Patient $record): string => $record->outstandingBalance() > 0 ? 'danger' : 'success'),

                TextColumn::make('created_at')
                    ->label('تاريخ التسجيل')
                    ->date('Y-m-d')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('gender')
                    ->label('النوع')
                    ->options(Gender::class),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
