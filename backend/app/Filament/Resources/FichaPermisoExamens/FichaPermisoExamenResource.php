<?php

namespace App\Filament\Resources\FichaPermisoExamens;

use App\Filament\Resources\FichaPermisoExamens\Pages\ListFichaPermisoExamens;
use App\Filament\Resources\FichaPermisoExamens\Schemas\FichaPermisoExamenForm;
use App\Filament\Resources\FichaPermisoExamens\Tables\FichaPermisoExamensTable;
use App\Models\FichaPermisoExamen;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class FichaPermisoExamenResource extends Resource
{
    protected static ?string $model = FichaPermisoExamen::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = 'Mesas y Actas';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Permiso de Examen';

    protected static ?string $pluralModelLabel = 'Permisos de Examen';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['alumno', 'carrera', 'convocatoria'])
            ->withCount('items');
    }

    public static function form(Schema $schema): Schema
    {
        return FichaPermisoExamenForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FichaPermisoExamensTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFichaPermisoExamens::route('/'),
        ];
    }
}
