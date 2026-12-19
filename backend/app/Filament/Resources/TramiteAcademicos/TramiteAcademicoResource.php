<?php

namespace App\Filament\Resources\TramiteAcademicos;

use App\Filament\Resources\TramiteAcademicos\Pages\ListTramiteAcademicos;
use App\Filament\Resources\TramiteAcademicos\Tables\TramiteAcademicosTable;
use App\Models\TramiteAcademico;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class TramiteAcademicoResource extends Resource
{
    protected static ?string $model = TramiteAcademico::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Estudiantes';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'Trámite Académico';

    protected static ?string $pluralModelLabel = 'Trámites Académicos';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'alumno',
                'carrera',
                'planEstudio',
                'tipoTramite',
                'gestionadoPor',
            ])
            ->orderByDesc('id');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function table(Table $table): Table
    {
        return TramiteAcademicosTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTramiteAcademicos::route('/'),
        ];
    }
}
