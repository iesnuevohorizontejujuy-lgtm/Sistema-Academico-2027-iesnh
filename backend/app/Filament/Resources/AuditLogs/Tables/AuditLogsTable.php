<?php

namespace App\Filament\Resources\AuditLogs\Tables;

use App\Models\AuditLog;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AuditLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),
                TextColumn::make('actor.userName')
                    ->label('Usuario')
                    ->placeholder('Sistema')
                    ->searchable(),
                TextColumn::make('accion')
                    ->label('Acción')
                    ->badge()
                    ->searchable(),
                TextColumn::make('entidad_tipo')
                    ->label('Entidad')
                    ->formatStateUsing(fn (string $state, AuditLog $record): string => class_basename($state)." #{$record->entidad_id}"),
                TextColumn::make('motivo')
                    ->label('Motivo')
                    ->placeholder('-')
                    ->limit(50),
                TextColumn::make('ip')
                    ->label('IP')
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('accion')
                    ->label('Acción')
                    ->options(fn (): array => AuditLog::query()
                        ->distinct()
                        ->orderBy('accion')
                        ->pluck('accion', 'accion')
                        ->all()),
            ]);
    }
}
