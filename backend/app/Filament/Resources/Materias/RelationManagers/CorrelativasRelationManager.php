<?php

namespace App\Filament\Resources\Materias\RelationManagers;

use App\Enums\CondicionCorrelativa;
use App\Models\Materia;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CorrelativasRelationManager extends RelationManager
{
    protected static string $relationship = 'correlativaRegistros';

    protected static ?string $title = 'Correlativas';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('correlativa_id')
                    ->label('Materia correlativa')
                    ->required()
                    ->searchable()
                    ->options(function (): array {
                        /** @var Materia $owner */
                        $owner = $this->getOwnerRecord();

                        return Materia::query()
                            ->where('carrera_id', $owner->carrera_id)
                            ->whereKeyNot($owner->id)
                            ->orderBy('anio')
                            ->orderBy('nombre')
                            ->pluck('nombre', 'id')
                            ->all();
                    }),
                Select::make('condicion')
                    ->label('Condición exigida')
                    ->options(collect(CondicionCorrelativa::cases())->mapWithKeys(
                        fn (CondicionCorrelativa $case): array => [$case->value => $case->label()],
                    )->all())
                    ->required()
                    ->default(CondicionCorrelativa::Regular->value),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('correlativa.nombre')
                    ->label('Correlativa')
                    ->searchable(),
                TextColumn::make('correlativa.anio')
                    ->label('Año'),
                TextColumn::make('condicion')
                    ->label('Condición')
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof CondicionCorrelativa ? $state->label() : (string) $state),
            ])
            ->headerActions([
                CreateAction::make(),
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
