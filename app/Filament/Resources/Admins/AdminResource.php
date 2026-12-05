<?php

namespace App\Filament\Resources\Admins;

use App\Filament\Resources\Admins\Pages\CreateAdmin;
use App\Filament\Resources\Admins\Pages\EditAdmin;
use App\Filament\Resources\Admins\Pages\ListAdmins;
use App\Models\Admin;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Spatie\Permission\Models\Role;
use UnitEnum;

class AdminResource extends Resource
{
    protected static ?string $model = Admin::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $navigationLabel = 'الموظفون والصلاحيات';

    protected static ?string $modelLabel = 'موظف';

    protected static ?string $pluralModelLabel = 'حسابات الموظفين والأدوار';

    protected static string|UnitEnum|null $navigationGroup = 'الإدارة والأمان';

    protected static ?int $navigationSort = 0;

    public static function canViewAny(): bool
    {
        $user = auth('admin')->user();

        return $user instanceof Admin && $user->hasRole('super_admin');
    }

    public static function roleLabels(): array
    {
        return [
            'super_admin' => 'مدير العيادة',
            'doctor' => 'طبيب',
            'receptionist' => 'موظف استقبال',
            'accountant' => 'محاسب مالي',
        ];
    }

    public static function formatRoleName(?string $roleName): string
    {
        return static::roleLabels()[$roleName ?? ''] ?? ($roleName ?? 'بدون دور');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات حساب الموظف')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('الاسم الكامل')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('email')
                            ->label('البريد الإلكتروني')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),

                        TextInput::make('password')
                            ->label('كلمة المرور')
                            ->password()
                            ->revealable()
                            ->minLength(8)
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText('اتركها فارغة عند التعديل للإبقاء على كلمة المرور الحالية.'),

                        Select::make('role')
                            ->label('الدور الوظيفي')
                            ->options(function (): array {
                                $labels = static::roleLabels();

                                return Role::query()
                                    ->where('guard_name', 'admin')
                                    ->pluck('name')
                                    ->mapWithKeys(fn (string $name): array => [$name => $labels[$name] ?? $name])
                                    ->all();
                            })
                            ->required()
                            ->dehydrated(false),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),

                TextColumn::make('name')
                    ->label('الاسم')
                    ->weight('bold')
                    ->searchable(),

                TextColumn::make('email')
                    ->label('البريد الإلكتروني')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('roles.name')
                    ->label('الدور الوظيفي')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => static::formatRoleName($state))
                    ->color(fn (?string $state): string => match ($state) {
                        'super_admin' => 'danger',
                        'doctor' => 'primary',
                        'receptionist' => 'info',
                        'accountant' => 'warning',
                        default => 'gray',
                    }),

                TextColumn::make('created_at')
                    ->label('تاريخ الإنشاء')
                    ->date('Y-m-d')
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->visible(function (Admin $record): bool {
                        $actor = auth('admin')->user();

                        return $actor instanceof Admin && $actor->can('delete', $record);
                    }),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAdmins::route('/'),
            'create' => CreateAdmin::route('/create'),
            'edit' => EditAdmin::route('/{record}/edit'),
        ];
    }
}
