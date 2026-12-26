<?php

namespace App\Filament\Resources\Cursadas;

use App\Filament\Resources\Cursadas\Pages\ListCursadas;
use App\Filament\Resources\Cursadas\Pages\NominaComision;
use App\Filament\Resources\Cursadas\Schemas\CursadaForm;
use App\Filament\Resources\Cursadas\Tables\CursadasTable;
use App\Models\Cursada;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class CursadaResource extends Resource
{
    protected static ?string $model = Cursada::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Estudiantes';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Cursada';

    protected static ?string $pluralModelLabel = 'Cursadas';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['alumno', 'clase.materia', 'clase.curso.modulo']);
    }

    public static function form(Schema $schema): Schema
    {
        return CursadaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CursadasTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCursadas::route('/'),
            'nomina' => NominaComision::route('/comisiones/{comision}'),
        ];
    }
}
