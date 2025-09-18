<?php

namespace App\Filament\Resources\FloorPlanResource\Pages;

use App\Filament\Resources\FloorPlanResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Log;

class CreateFloorPlan extends CreateRecord
{
    protected static string $resource = FloorPlanResource::class;

    // Debug data sebelum create
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        Log::info('CreateFloorPlan - Form data before create:', $data);
        
        // Pastikan layout tidak null/kosong
        if (empty($data['layout']) || $data['layout'] === 'null') {
            $data['layout'] = '{"type":"FeatureCollection","features":[]}';
            Log::info('CreateFloorPlan - Layout was empty, set to default');
        } else {
            Log::info('CreateFloorPlan - Layout has data:', ['length' => strlen($data['layout'])]);
        }
        
        // Validate JSON
        if (is_string($data['layout'])) {
            $decoded = json_decode($data['layout'], true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::error('CreateFloorPlan - Invalid JSON in layout:', ['error' => json_last_error_msg()]);
                $data['layout'] = '{"type":"FeatureCollection","features":[]}';
            } else {
                Log::info('CreateFloorPlan - Valid JSON, features count:', [
                    'count' => isset($decoded['features']) ? count($decoded['features']) : 0
                ]);
            }
        }
        
        return $data;
    }

    // Override method dengan signature yang benar
    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model
    {
        // Log raw request data
        Log::info('CreateFloorPlan - Raw request data:', request()->all());
        Log::info('CreateFloorPlan - Processed form data:', $data);
        
        // Force set layout if empty but exists in request
        if (empty($data['layout']) || $data['layout'] === '{"type":"FeatureCollection","features":[]}') {
            // Try different possible field names
            $possibleFieldNames = ['data.layout', 'layout', 'data[layout]'];
            
            foreach ($possibleFieldNames as $fieldName) {
                $layoutFromRequest = request()->input($fieldName);
                if (!empty($layoutFromRequest) && $layoutFromRequest !== '{"type":"FeatureCollection","features":[]}') {
                    $data['layout'] = $layoutFromRequest;
                    Log::info('CreateFloorPlan - Got layout from request field:', [
                        'field' => $fieldName, 
                        'layout' => $layoutFromRequest
                    ]);
                    break;
                }
            }
        }
        
        return parent::handleRecordCreation($data);
    }

    // Debug setelah record dibuat
    protected function afterCreate(): void
    {
        Log::info('CreateFloorPlan - Record created:', [
            'id' => $this->record->id,
            'name' => $this->record->name,
            'layout_length' => strlen($this->record->layout ?? ''),
            'layout_preview' => substr($this->record->layout ?? '', 0, 100)
        ]);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}