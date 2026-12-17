<?php

namespace App\Filament\Resources\OdijCarreraEquivalencias\RelationManagers;

use App\Models\Modulo;
use App\Models\OdijCarreraEquivalencia;
use App\Support\AsocodijNombreNormalizer;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CursoEquivalenciasRelationManager extends RelationManager
{
    protected static string $relationship = 'cursoEquivalencias';

    protected static ?string $title = 'Equivalencias de Curso / Año';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('modulo_id')
                    ->label('Módulo del plan')
                    ->required()
                    ->options(function (): array {
                        /** @var OdijCarreraEquivalencia $owner */
                        $owner = $this->getOwnerRecord();

                        return Modulo::query()
                            ->where('plan_estudio_id', $owner->plan_estudio_id)
                            ->orderBy('orden')
                            ->pluck('nombre', 'id')
                            ->all();
                    }),
                TextInput::make('nombre_externo')
                    ->label('Nombre curso en ODIJ')
                    ->required()
                    ->maxLength(150)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (?string $state, Set $set): void {
                        if (filled($state)) {
                            $set('clave_externa', AsocodijNombreNormalizer::curso($state));
                        }
                    }),
                TextInput::make('clave_externa')
                    ->label('Clave normalizada')
                    ->required()
                    ->maxLength(190),
                Toggle::make('activa')
                    ->label('Activa')
                    ->default(true),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nombre_externo')
                    ->label('Nombre ODIJ')
                    ->searchable(),
                TextColumn::make('modulo.nombre')
                    ->label('Módulo'),
                IconColumn::make('activa')
                    ->label('Activa')
                    ->boolean(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->mutateDataUsing(function (array $data): array {
                        if (empty($data['clave_externa']) && ! empty($data['nombre_externo'])) {
                            $data['clave_externa'] = AsocodijNombreNormalizer::curso((string) $data['nombre_externo']);
                        }

                        return $data;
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
