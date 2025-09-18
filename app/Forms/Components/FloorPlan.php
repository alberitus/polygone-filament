<?php

namespace App\Forms\Components;

use Illuminate\Support\Facades\Log;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Concerns\HasPlaceholder;

class FloorPlan extends Field
{
    use HasPlaceholder;

    protected string $view = 'forms.components.floor-plan';

    protected function setUp(): void
    {
        parent::setUp();

        // Set default value
        $this->default('{"type":"FeatureCollection","features":[]}');
        
        // Make sure field is dehydrated
        $this->dehydrated(true);
        
        // Disable live updates
        $this->live(false);
        
        // Set as statePath to ensure proper name generation
        $this->statePath('layout');
        
        // Handle dehydration explicitly
        $this->dehydrateStateUsing(function ($state) {
            Log::info('FloorPlan dehydrateStateUsing:', [
                'state' => $state,
                'type' => gettype($state),
                'length' => is_string($state) ? strlen($state) : 'not_string'
            ]);
            
            // Always return the state as-is unless it's null
            if (is_null($state) || $state === '' || $state === 'null') {
                Log::info('FloorPlan: State was null/empty, returning default');
                return '{"type":"FeatureCollection","features":[]}';
            }
            
            // Validate JSON if it's a string
            if (is_string($state)) {
                $decoded = json_decode($state, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $featuresCount = isset($decoded['features']) ? count($decoded['features']) : 0;
                    Log::info('FloorPlan: Valid JSON with features:', ['count' => $featuresCount]);
                    
                    // Log the actual features for debugging
                    if ($featuresCount > 0) {
                        Log::info('FloorPlan: Features data:', ['features' => $decoded['features']]);
                    }
                    
                    return $state;
                } else {
                    Log::error('FloorPlan: Invalid JSON, error:', ['error' => json_last_error_msg()]);
                }
            }
            
            Log::info('FloorPlan: Fallback to default');
            return '{"type":"FeatureCollection","features":[]}';
        });
    }

    // Override getName to ensure proper field name
    public function getName(): string
    {
        $name = parent::getName();
        Log::info('FloorPlan getName:', ['name' => $name]);
        return $name;
    }

    // Override getStatePath
    public function getStatePath(bool $isAbsolute = true): string
    {
        $path = parent::getStatePath($isAbsolute);
        Log::info('FloorPlan getStatePath:', ['path' => $path, 'absolute' => $isAbsolute]);
        return $path;
    }
}