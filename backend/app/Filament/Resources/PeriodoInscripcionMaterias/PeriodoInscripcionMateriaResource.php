<?php

namespace App\Filament\Resources\PeriodoInscripcionMaterias;

use App\Filament\Resources\PeriodoInscripcionMaterias\Pages\CreatePeriodoInscripcionMateria;
use App\Filament\Resources\PeriodoInscripcionMaterias\Pages\EditPeriodoInscripcionMateria;
use App\Filament\Resources\PeriodoInscripcionMaterias\Pages\ListPeriodoInscripcionMaterias;
use App\Filament\Resources\PeriodoInscripcionMaterias\Schemas\PeriodoInscripcionMateriaForm;
use App\Filament\Resources\PeriodoInscripcionMaterias\Tables\PeriodoInscripcionMateriasTable;
use App\Models\PeriodoInscripcionMateria;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class PeriodoInscripcionMateriaResource extends Resource
{
    protected static ?string $model = PeriodoInscripcionMateria::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Inscripciones Materias';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Período de Inscripción';

    protected static ?string $pluralModelLabel = 'Períodos de Inscripción';

    public static function form(Schema $schema): Schema
    {
        return PeriodoInscripcionMateriaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PeriodoInscripcionMateriasTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPeriodoInscripcionMaterias::route('/'),
            'create' => CreatePeriodoInscripcionMateria::route('/create'),
            'edit' => EditPeriodoInscripcionMateria::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
