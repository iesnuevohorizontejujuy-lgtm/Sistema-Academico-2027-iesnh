<?php

namespace App\Filament\Resources\Carreras\RelationManagers;

use App\Models\Modulo;
use App\Models\PlanEstudio;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PlanesEstudioRelationManager extends RelationManager
{
    protected static string $relationship = 'planesEstudio';

    protected static ?string $title = 'Planes de Estudio';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nombre')
                    ->label('Nombre del plan')
                    ->required()
                    ->maxLength(150),
                TextInput::make('resolucion')
                    ->label('Resolución')
                    ->maxLength(100),
                TextInput::make('cohorte_desde')
                    ->label('Cohorte desde')
                    ->numeric()
                    ->minValue(2000)
                    ->maxValue(2100),
                TextInput::make('cohorte_hasta')
                    ->label('Cohorte hasta')
                    ->numeric()
                    ->minValue(2000)
                    ->maxValue(2100),
                Toggle::make('activo')
                    ->label('Plan vigente')
                    ->default(true),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nombre')
            ->columns([
                TextColumn::make('nombre')
                    ->label('Plan')
                    ->searchable(),
                TextColumn::make('resolucion')
                    ->label('Resolución')
                    ->placeholder('-'),
                TextColumn::make('cohorte_desde')
                    ->label('Desde'),
                TextColumn::make('cohorte_hasta')
                    ->label('Hasta')
                    ->placeholder('Vigente'),
                IconColumn::make('activo')
                    ->label('Activo')
                    ->boolean(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->after(function (PlanEstudio $record): void {
                        foreach ([1 => '1° Año', 2 => '2° Año', 3 => '3° Año'] as $orden => $nombre) {
                            Modulo::query()->firstOrCreate(
                                [
                                    'plan_estudio_id' => $record->id,
                                    'orden' => $orden,
                                ],
                                ['nombre' => $nombre],
                            );
                        }
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
