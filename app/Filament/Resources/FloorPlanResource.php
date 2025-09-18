<?php

namespace App\Filament\Resources;

use Filament\Forms;
use Filament\Tables;
use Filament\Forms\Form;
use App\Models\FloorPlan;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use Illuminate\Support\Facades\Log;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Resources\FloorPlanResource\Pages;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Forms\Components\FloorPlan as FloorPlanField;
use App\Filament\Resources\FloorPlanResource\RelationManagers;

class FloorPlanResource extends Resource
{
    protected static ?string $model = FloorPlan::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('name')
                    ->label('Nama Denah')
                    ->required()
                    ->maxLength(255),

                FloorPlanField::make('layout')
                    ->label('Denah (Floor Plan)')
                    ->columnSpanFull(),
                    Textarea::make('layout_debug')
                ->label('Layout Debug (Read Only)')
                ->disabled()
                ->rows(3)
                ->default(function ($get) {
                    return $get('layout') ?? 'No data';
                })
                ->live()
                ->afterStateUpdated(function ($state, $set, $get) {
                    // Sync dengan layout field
                    Log::info('Layout debug updated:', ['state' => $state]);
                })
                ->columnSpanFull(),

            // Textarea manual untuk test input
            Textarea::make('layout_manual')
                ->label('Manual Layout Input (for testing)')
                ->rows(3)
                ->helperText('Paste the JSON data here to test')
                ->afterStateUpdated(function ($state, $set) {
                    if (!empty($state)) {
                        $set('layout', $state);
                        Log::info('Manual layout set:', ['state' => $state]);
                    }
                })
                ->live()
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
