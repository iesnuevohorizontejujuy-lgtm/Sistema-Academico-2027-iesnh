<?php

namespace App\Filament\Resources\OrdenInscripcionMaterias;

use App\Filament\Resources\OrdenInscripcionMaterias\Pages\ListOrdenInscripcionMaterias;
use App\Filament\Resources\OrdenInscripcionMaterias\Schemas\OrdenInscripcionMateriaForm;
use App\Filament\Resources\OrdenInscripcionMaterias\Tables\OrdenInscripcionMateriasTable;
use App\Models\OrdenInscripcionMateria;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class OrdenInscripcionMateriaResource extends Resource
{
    protected static ?string $model = OrdenInscripcionMateria::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static string|UnitEnum|null $navigationGroup = 'Inscripciones Materias';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Orden de Inscripción';

    protected static ?string $pluralModelLabel = 'Órdenes de Inscripción';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['alumno', 'carrera', 'periodoInscripcion'])
            ->withCount('items');
    }

    public static function form(Schema $schema): Schema
    {
        return OrdenInscripcionMateriaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OrdenInscripcionMateriasTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrdenInscripcionMaterias::route('/'),
        ];
    }
}
