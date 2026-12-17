<?php

namespace App\Filament\Resources\OdijCarreraEquivalencias;

use App\Filament\Resources\OdijCarreraEquivalencias\Pages\CreateOdijCarreraEquivalencia;
use App\Filament\Resources\OdijCarreraEquivalencias\Pages\EditOdijCarreraEquivalencia;
use App\Filament\Resources\OdijCarreraEquivalencias\Pages\ListOdijCarreraEquivalencias;
use App\Filament\Resources\OdijCarreraEquivalencias\RelationManagers\CursoEquivalenciasRelationManager;
use App\Filament\Resources\OdijCarreraEquivalencias\Schemas\OdijCarreraEquivalenciaForm;
use App\Filament\Resources\OdijCarreraEquivalencias\Tables\OdijCarreraEquivalenciasTable;
use App\Models\OdijCarreraEquivalencia;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class OdijCarreraEquivalenciaResource extends Resource
{
    protected static ?string $model = OdijCarreraEquivalencia::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|UnitEnum|null $navigationGroup = 'Integraciones';

    protected static ?string $modelLabel = 'Equivalencia ODIJ';

    protected static ?string $pluralModelLabel = 'Equivalencias ODIJ';

    public static function form(Schema $schema): Schema
    {
        return OdijCarreraEquivalenciaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OdijCarreraEquivalenciasTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            CursoEquivalenciasRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOdijCarreraEquivalencias::route('/'),
            'create' => CreateOdijCarreraEquivalencia::route('/create'),
            'edit' => EditOdijCarreraEquivalencia::route('/{record}/edit'),
        ];
    }
}
