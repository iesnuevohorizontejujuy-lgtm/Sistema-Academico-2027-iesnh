<?php

namespace App\Filament\Resources\ConvocatoriaExamens;

use App\Filament\Resources\ConvocatoriaExamens\Pages\CreateConvocatoriaExamen;
use App\Filament\Resources\ConvocatoriaExamens\Pages\EditConvocatoriaExamen;
use App\Filament\Resources\ConvocatoriaExamens\Pages\ListConvocatoriaExamens;
use App\Filament\Resources\ConvocatoriaExamens\Schemas\ConvocatoriaExamenForm;
use App\Filament\Resources\ConvocatoriaExamens\Tables\ConvocatoriaExamensTable;
use App\Models\ConvocatoriaExamen;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class ConvocatoriaExamenResource extends Resource
{
    protected static ?string $model = ConvocatoriaExamen::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    protected static string|UnitEnum|null $navigationGroup = 'Mesas y Actas';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Convocatoria de Examen';

    protected static ?string $pluralModelLabel = 'Convocatorias de Examen';

    public static function form(Schema $schema): Schema
    {
        return ConvocatoriaExamenForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ConvocatoriaExamensTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListConvocatoriaExamens::route('/'),
            'create' => CreateConvocatoriaExamen::route('/create'),
            'edit' => EditConvocatoriaExamen::route('/{record}/edit'),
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
