<?php

namespace App\Filament\Resources\MesaExamens;

use App\Filament\Resources\MesaExamens\Pages\CreateMesaExamen;
use App\Filament\Resources\MesaExamens\Pages\EditMesaExamen;
use App\Filament\Resources\MesaExamens\Pages\ListMesaExamens;
use App\Filament\Resources\MesaExamens\RelationManagers\InscripcionesMesaRelationManager;
use App\Filament\Resources\MesaExamens\Schemas\MesaExamenForm;
use App\Filament\Resources\MesaExamens\Tables\MesaExamensTable;
use App\Models\MesaExamen;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class MesaExamenResource extends Resource
{
    protected static ?string $model = MesaExamen::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Mesas y Actas';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Mesa de Examen';

    protected static ?string $pluralModelLabel = 'Mesas de Examen';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['convocatoria', 'materia.carrera', 'presidente'])
            ->withCount('inscripciones');
    }

    public static function form(Schema $schema): Schema
    {
        return MesaExamenForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MesaExamensTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            InscripcionesMesaRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMesaExamens::route('/'),
            'create' => CreateMesaExamen::route('/create'),
            'edit' => EditMesaExamen::route('/{record}/edit'),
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
