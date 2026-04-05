<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AppSettingResource\Pages;
use App\Models\AppSetting;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AppSettingResource extends Resource
{
    protected static ?string $model = AppSetting::class;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'App Settings';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Toggle::make('paid_mode')
                    ->label('Paid Mode')
                    ->helperText('Enable to require subscription for premium features'),
                Forms\Components\TextInput::make('support_email')
                    ->email()
                    ->maxLength(255),
                Forms\Components\TextInput::make('tos_url')
                    ->label('Terms of Service URL')
                    ->url()
                    ->maxLength(255),
                Forms\Components\TextInput::make('privacy_url')
                    ->label('Privacy Policy URL')
                    ->url()
                    ->maxLength(255),
                Forms\Components\TextInput::make('tos_version')
                    ->label('ToS Version')
                    ->maxLength(20),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\IconColumn::make('paid_mode')
                    ->boolean()
                    ->label('Paid Mode'),
                Tables\Columns\TextColumn::make('support_email'),
                Tables\Columns\TextColumn::make('tos_url')
                    ->label('ToS URL')
                    ->limit(40),
                Tables\Columns\TextColumn::make('privacy_url')
                    ->label('Privacy URL')
                    ->limit(40),
                Tables\Columns\TextColumn::make('tos_version')
                    ->label('ToS Version'),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime('M j, Y H:i')
                    ->sortable(),
            ])
            ->filters([])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAppSettings::route('/'),
            'edit' => Pages\EditAppSetting::route('/{record}/edit'),
        ];
    }
}
