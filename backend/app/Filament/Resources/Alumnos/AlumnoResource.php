<?php

namespace App\Filament\Resources\Alumnos;

use App\Filament\Resources\Alumnos\Pages\BuscarAlumnoOdij;
use App\Filament\Resources\Alumnos\Pages\CreateAlumno;
use App\Filament\Resources\Alumnos\Pages\EditAlumno;
use App\Filament\Resources\Alumnos\Pages\ListAlumnos;
use App\Filament\Resources\Alumnos\RelationManagers\AlumnoCursosRelationManager;
use App\Filament\Resources\Alumnos\RelationManagers\AnaliticoRelationManager;
use App\Filament\Resources\Alumnos\RelationManagers\DocumentosRelationManager;
use App\Filament\Resources\Alumnos\RelationManagers\HistoriaAcademicaRelationManager;
use App\Filament\Resources\Alumnos\Schemas\AlumnoForm;
use App\Filament\Resources\Alumnos\Tables\AlumnosTable;
use App\Models\Alumno;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class AlumnoResource extends Resource
{
    protected static ?string $model = Alumno::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Estudiantes';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Alumno';

    protected static ?string $pluralModelLabel = 'Alumnos';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'localidad',
                'user',
                'alumnoCarreras.carrera',
                'alumnoCarreras.planEstudio',
                'documentos',
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return AlumnoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AlumnosTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            DocumentosRelationManager::class,
            AlumnoCursosRelationManager::class,
            HistoriaAcademicaRelationManager::class,
            AnaliticoRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAlumnos::route('/'),
            'create' => CreateAlumno::route('/create'),
            'buscar-odij' => BuscarAlumnoOdij::route('/buscar-odij'),
            'edit' => EditAlumno::route('/{record}/edit'),
        ];
    }
}
