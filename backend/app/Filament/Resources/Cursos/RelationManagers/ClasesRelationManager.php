<?php

namespace App\Filament\Resources\Cursos\RelationManagers;

use App\Models\Curso;
use App\Models\Docente;
use App\Models\Materia;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ClasesRelationManager extends RelationManager
{
    protected static string $relationship = 'clases';

    protected static ?string $title = 'Comisiones (Materias y Docentes)';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('materia_id')
                    ->label('Materia')
                    ->required()
                    ->searchable()
                    ->options(function (): array {
                        /** @var Curso $owner */
                        $owner = $this->getOwnerRecord();

                        return Materia::query()
                            ->where('carrera_id', $owner->carrera_id)
                            ->where('modulo_id', $owner->modulo_id)
                            ->where('activa', true)
                            ->orderBy('orden')
                            ->pluck('nombre', 'id')
                            ->all();
                    }),
                Select::make('docente_id')
                    ->label('Docente titular')
                    ->searchable()
                    ->options(fn (): array => Docente::query()
                        ->where('estado', 'activo')
                        ->orderBy('apellido')
                        ->get()
                        ->mapWithKeys(fn (Docente $docente): array => [
                            $docente->id => "{$docente->apellido}, {$docente->nombre} ({$docente->dni})",
                        ])
                        ->all()),
                TextInput::make('cupo_maximo')
                    ->label('Cupo máximo')
                    ->numeric()
                    ->minValue(1),
                Toggle::make('activa')
                    ->label('Comisión activa')
                    ->default(true),
                Repeater::make('horarios')
                    ->label('Horarios')
                    ->relationship('horarios')
                    ->columns(4)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('dia_semana')
                            ->label('Día')
                            ->options([
                                'Lunes' => 'Lunes',
                                'Martes' => 'Martes',
                                'Miércoles' => 'Miércoles',
                                'Jueves' => 'Jueves',
                                'Viernes' => 'Viernes',
                                'Sábado' => 'Sábado',
                            ])
                            ->required(),
                        TimePicker::make('hora_inicio')
                            ->label('Inicio')
                            ->seconds(false)
                            ->required(),
                        TimePicker::make('hora_fin')
                            ->label('Fin')
                            ->seconds(false)
                            ->required(),
                        TextInput::make('aula')
                            ->label('Aula')
                            ->maxLength(50),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('materia.nombre')
                    ->label('Materia')
                    ->searchable(),
                TextColumn::make('docente.apellido')
                    ->label('Docente')
                    ->formatStateUsing(fn (mixed $state, $record): string => $record->docente ? "{$record->docente->apellido}, {$record->docente->nombre}" : 'Sin asignar'),
                TextColumn::make('cupo_maximo')
                    ->label('Cupo')
                    ->placeholder('Sin límite'),
                IconColumn::make('activa')
                    ->label('Activa')
                    ->boolean(),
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
