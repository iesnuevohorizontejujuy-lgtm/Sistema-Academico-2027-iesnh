<?php

namespace App\Filament\Resources\TipoTramites;

use App\Filament\Resources\TipoTramites\Pages\CreateTipoTramite;
use App\Filament\Resources\TipoTramites\Pages\EditTipoTramite;
use App\Filament\Resources\TipoTramites\Pages\ListTipoTramites;
use App\Filament\Resources\TipoTramites\Schemas\TipoTramiteForm;
use App\Filament\Resources\TipoTramites\Tables\TipoTramitesTable;
use App\Models\TipoTramite;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class TipoTramiteResource extends Resource
{
    protected static ?string $model = TipoTramite::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Configuración';

    protected static ?string $modelLabel = 'Tipo de Trámite';

    protected static ?string $pluralModelLabel = 'Tipos de Trámite';

    public static function form(Schema $schema): Schema
    {
        return TipoTramiteForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TipoTramitesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTipoTramites::route('/'),
            'create' => CreateTipoTramite::route('/create'),
            'edit' => EditTipoTramite::route('/{record}/edit'),
        ];
    }
}
