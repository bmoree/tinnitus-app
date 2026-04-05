<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Filament\Resources\UserResource\RelationManagers;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use STS\FilamentImpersonate\Tables\Actions\Impersonate;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('email')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->disabled(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_superadmin')
                    ->boolean()
                    ->label('Admin'),
                Tables\Columns\TextColumn::make('subscription_override')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'grant' => 'success',
                        'revoke' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'grant' => 'Granted',
                        'revoke' => 'Revoked',
                        default => 'None',
                    })
                    ->label('Override'),
                Tables\Columns\TextColumn::make('subscription.status')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'active' => 'success',
                        'in_grace_period' => 'warning',
                        'in_billing_retry_period' => 'warning',
                        'expired' => 'danger',
                        default => 'gray',
                    })
                    ->label('Subscription')
                    ->default('None'),
                Tables\Columns\TextColumn::make('banned_at')
                    ->label('Banned')
                    ->dateTime('M j, Y')
                    ->placeholder('—')
                    ->color('danger'),
                Tables\Columns\TextColumn::make('email_verified_at')
                    ->label('Verified')
                    ->dateTime('M j, Y')
                    ->placeholder('Unverified'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('M j, Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_superadmin')
                    ->label('Superadmin'),
                Tables\Filters\TernaryFilter::make('is_banned')
                    ->label('Banned')
                    ->queries(
                        true: fn ($query) => $query->whereNotNull('banned_at'),
                        false: fn ($query) => $query->whereNull('banned_at'),
                    ),
                Tables\Filters\SelectFilter::make('subscription_status')
                    ->label('Subscription')
                    ->options([
                        'subscribed' => 'Subscribed',
                        'unsubscribed' => 'Unsubscribed',
                    ])
                    ->query(fn ($query, array $data) => match ($data['value'] ?? null) {
                        'subscribed' => $query->whereHas('subscription'),
                        'unsubscribed' => $query->whereDoesntHave('subscription'),
                        default => $query,
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('overrideSubscription')
                    ->label('Override')
                    ->icon('heroicon-o-shield-check')
                    ->form([
                        Forms\Components\Select::make('subscription_override')
                            ->label('Override Type')
                            ->options([
                                '' => 'None (use RevenueCat state)',
                                'grant' => 'Grant access (bypass RevenueCat)',
                                'revoke' => 'Revoke access (override RevenueCat)',
                            ])
                            ->default(fn (User $record) => $record->subscription_override ?? ''),
                    ])
                    ->action(function (User $record, array $data): void {
                        $record->forceFill([
                            'subscription_override' => $data['subscription_override'] ?: null,
                        ])->save();
                        Notification::make()->title('Subscription override updated')->success()->send();
                    })
                    ->requiresConfirmation()
                    ->modalHeading('Override Subscription')
                    ->modalDescription(fn (User $record) => "Override subscription for {$record->name} ({$record->email})"),
                Impersonate::make()
                    ->label('Impersonate')
                    ->visible(fn (User $record): bool => ! $record->is_superadmin)
                    ->color('warning'),
                Tables\Actions\Action::make('toggleBan')
                    ->label(fn (User $record): string => $record->is_banned ? 'Unban' : 'Ban')
                    ->icon(fn (User $record): string => $record->is_banned ? 'heroicon-o-lock-open' : 'heroicon-o-no-symbol')
                    ->color(fn (User $record): string => $record->is_banned ? 'success' : 'danger')
                    ->form(fn (User $record): array => $record->is_banned ? [] : [
                        Forms\Components\Textarea::make('ban_reason')
                            ->label('Reason for ban')
                            ->required()
                            ->maxLength(500),
                    ])
                    ->action(function (User $record, array $data): void {
                        if ($record->is_banned) {
                            $record->forceFill(['banned_at' => null, 'ban_reason' => null])->save();
                            Notification::make()->title("{$record->name} has been unbanned")->success()->send();
                        } else {
                            $record->forceFill([
                                'banned_at' => now(),
                                'ban_reason' => $data['ban_reason'],
                            ])->save();
                            $record->tokens()->delete();
                            Notification::make()->title("{$record->name} has been banned")->warning()->send();
                        }
                    })
                    ->requiresConfirmation()
                    ->modalHeading(fn (User $record): string => $record->is_banned ? "Unban {$record->name}?" : "Ban {$record->name}?")
                    ->visible(fn (User $record): bool => ! $record->is_superadmin),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                            $records->reject(fn ($record) => $record->is_superadmin)->each->delete();
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\SubscriptionsRelationManager::class,
            RelationManagers\GenerationsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
