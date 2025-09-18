<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FloorPlanResource\Pages;
use App\Filament\Resources\FloorPlanResource\RelationManagers;
use App\Models\FloorPlan;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use App\Forms\Components\FloorPlan as FloorPlanField;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class FloorPlanResource extends Resource
{
    protected static ?string $model = FloorPlan::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Nama Denah')
                    ->required()
                    ->maxLength(255),

                FloorPlanField::make('layout')
                    ->label('Denah (Floor Plan)')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->sortable(),
                Tables\Columns\TextColumn::make('name')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFloorPlans::route('/'),
            'create' => Pages\CreateFloorPlan::route('/create'),
            'edit' => Pages\EditFloorPlan::route('/{record}/edit'),
        ];
    }
}
