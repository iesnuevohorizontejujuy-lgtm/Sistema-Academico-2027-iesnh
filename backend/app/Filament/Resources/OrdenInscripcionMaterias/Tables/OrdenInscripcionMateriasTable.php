<?php

namespace App\Filament\Resources\OrdenInscripcionMaterias\Tables;

use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OrdenInscripcionMateriasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('public_token')
                    ->label('Token')
                    ->copyable()
                    ->limit(12),
                TextColumn::make('alumno.dni')
                    ->label('DNI')
                    ->searchable(),
                TextColumn::make('alumno.apellido')
                    ->label('Alumno')
                    ->formatStateUsing(fn (mixed $state, $record): string => "{$record->alumno->apellido}, {$record->alumno->nombre}")
                    ->searchable(),
                TextColumn::make('carrera.nombre')
                    ->label('Carrera'),
                TextColumn::make('ciclo_lectivo')
                    ->label('Ciclo'),
                TextColumn::make('items_count')
                    ->label('Materias'),
                TextColumn::make('monto')
                    ->label('Monto')
                    ->money('ARS'),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'pending', 'in_process', 'payment_pending' => 'warning',
                        'rejected', 'cancelled', 'payment_error', 'payment_mismatch' => 'danger',
                        default => 'gray',
                    }),
                IconColumn::make('exenta_pago')
                    ->label('Exenta')
                    ->boolean(),
                TextColumn::make('paid_at')
                    ->label('Acreditado')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('-'),
            ]);
    }
}
