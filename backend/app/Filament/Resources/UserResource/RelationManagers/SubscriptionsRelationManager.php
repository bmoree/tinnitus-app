<?php

namespace App\Filament\Resources\UserResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class SubscriptionsRelationManager extends RelationManager
{
    protected static string $relationship = 'subscriptions';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('revenuecat_product_id')
                    ->label('Product')
                    ->searchable(),
                Tables\Columns\TextColumn::make('store')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'APP_STORE' => 'info',
                        'PLAY_STORE' => 'success',
                        'RC_BILLING' => 'warning',
                        'STRIPE' => 'primary',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'in_grace_period' => 'warning',
                        'in_billing_retry_period' => 'warning',
                        'expired' => 'danger',
                        'paused' => 'gray',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('period_type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'trial' => 'info',
                        'intro' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('purchased_at')
                    ->dateTime('M j, Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('expires_at')
                    ->dateTime('M j, Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('cancel_reason')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('purchased_at', 'desc')
            ->filters([])
            ->actions([])
            ->bulkActions([]);
    }
}
