{{-- resources/views/forms/components/floor-plan.blade.php --}}
<div class="fi-fo-field-wrp">
    <div class="grid gap-2">
        @if ($getLabel())
            <div class="flex items-center justify-between gap-3">
                <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3">
                    <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                        {{ $getLabel() }}
                    </span>
                </label>
            </div>
        @endif

        <div class="grid auto-cols-fr gap-y-2">
            <div id="map-{{ $getId() }}" style="width: 100%; height: 500px; background:white;"></div>
            
            {{-- Hidden input dengan wire:model untuk Livewire --}}
            <input 
                type="hidden" 
                id="{{ $getId() }}" 
                name="{{ $getName() }}" 
                value="{{ $getState() ?? '{"type":"FeatureCollection","features":[]}' }}"
                x-data="{
                    value: '{{ $getState() ?? '{"type":"FeatureCollection","features":[]}' }}'
                }"
                x-model="value"
                @if($isDisabled()) disabled @endif
            >

            @if ($getHelperText())
                <div class="fi-fo-field-wrp-hint text-sm text-gray-500 dark:text-gray-400">
                    {{ $getHelperText() }}
                </div>
            @endif
        </div>
    </div>

    @once
        {{-- Leaflet CSS --}}
        <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
        <link rel="stylesheet" href="https://unpkg.com/leaflet.pm/dist/leaflet.pm.css" />

        <style>
            .map-label {
                font-weight: bold;
                color: black;
                background: transparent;
                border: none;
                box-shadow: none;
                font-size: 14px;
            }
        </style>
    @endonce

    @once
        {{-- Leaflet JS --}}
        <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
        <script src="https://unpkg.com/leaflet.pm/dist/leaflet.pm.min.js"></script>
    @endonce

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const mapId = "map-{{ $getId() }}";
            const inputId = "{{ $getId() }}";
            const fieldName = "{{ $getName() }}";
            
            console.log('FloorPlan script loaded for:', mapId, inputId, fieldName);
            
            // Skip if map already initialized
            if (window['map_' + inputId]) {
                console.log('Map already initialized, skipping');
                return;
            }
            
            const map = L.map(mapId, {
                crs: L.CRS.Simple,
                minZoom: -2,
                maxZoom: 2
            });

            // Store map reference
            window['map_' + inputId] = map;
            console.log('Map created successfully');

            const w = 1000, h = 800;
            const bounds = [[0, 0], [h, w]];
            map.setView([h / 2, w / 2], 0);
            map.setMaxBounds(bounds);

            // Draw grid
            function drawGrid(size) {
                for (let x = 0; x <= w; x += size) {
                    L.polyline([[0, x], [h, x]], {
                        color: "#eee",
                        weight: 1,
                        interactive: false
                    }).addTo(map);
                }
                for (let y = 0; y <= h; y += size) {
                    L.polyline([[y, 0], [y, w]], {
                        color: "#eee",
                        weight: 1,
                        interactive: false
                    }).addTo(map);
                }
            }
            drawGrid(50);
            console.log('Grid drawn');

            // Feature group for drawn items
            const drawnItems = L.featureGroup().addTo(map);
            
            // Store globally for debugging
            window['drawnItems_' + inputId] = drawnItems;
            console.log('DrawnItems feature group created');

            // Add PM controls
            map.pm.addControls({
                position: 'topleft',
                drawCircle: false,
            });
            console.log('PM controls added');

            function updateHiddenInput() {
                console.log('updateHiddenInput called');
                
                const fc = {
                    type: 'FeatureCollection',
                    features: [],
                };
                
                let layerCount = 0;
                drawnItems.eachLayer(layer => {
                    layerCount++;
                    console.log('Processing layer', layerCount, layer);
                    
                    let feature = layer.toGeoJSON();
                    console.log('Layer GeoJSON:', feature);
                    
                    // Get room name from tooltip
                    if (layer._roomName) {
                        feature.properties = feature.properties || {};
                        feature.properties.name = layer._roomName;
                        console.log('Layer has room name:', layer._roomName);
                    } else {
                        console.log('Layer has no room name');
                    }
                    
                    fc.features.push(feature);
                });
                
                console.log('Total layers processed:', layerCount);
                console.log('Generated FeatureCollection:', fc);
                
                const jsonString = JSON.stringify(fc);
                const hiddenInput = document.getElementById(inputId);
                
                if (hiddenInput) {
                    console.log('Hidden input found, updating value');
                    
                    // Update value using multiple methods
                    hiddenInput.value = jsonString;
                    hiddenInput.setAttribute('value', jsonString);
                    
                    // Update Alpine.js x-model if exists
                    if (hiddenInput._x_model) {
                        hiddenInput._x_model.set(jsonString);
                    }
                    
                    // Try to trigger Filament/Livewire updates
                    const events = ['input', 'change', 'blur', 'keyup', 'paste'];
                    events.forEach(eventType => {
                        hiddenInput.dispatchEvent(new Event(eventType, { bubbles: true }));
                    });
                    
                    // Custom events for Filament
                    hiddenInput.dispatchEvent(new CustomEvent('filament:update', { 
                        detail: { value: jsonString },
                        bubbles: true 
                    }));
                    
                    // Try Alpine.js events
                    if (window.Alpine) {
                        hiddenInput.dispatchEvent(new CustomEvent('alpine:update', { 
                            detail: { value: jsonString },
                            bubbles: true 
                        }));
                    }
                    
                    // Try Livewire events
                    if (window.Livewire) {
                        try {
                            window.Livewire.dispatch('field-updated', {
                                field: fieldName,
                                value: jsonString
                            });
                        } catch (e) {
                            console.log('Livewire dispatch failed:', e);
                        }
                    }
                    
                    console.log('Hidden input updated with:', jsonString);
                    console.log('Hidden input current value:', hiddenInput.value);
                    
                    // Test if input appears in FormData now
                    const form = hiddenInput.closest('form');
                    if (form) {
                        const testFormData = new FormData(form);
                        const inputValue = testFormData.get(fieldName);
                        console.log('FormData test - field value:', inputValue);
                        
                        // Try to trigger form change event
                        form.dispatchEvent(new Event('change', { bubbles: true }));
                        form.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                } else {
                    console.error('Hidden input not found with ID:', inputId);
                }
            }

            // Handle shape creation
            map.on('pm:create', e => {
                console.log('pm:create event triggered', e);
                
                let layer = e.layer;
                console.log('Created layer type:', layer.constructor.name);

                // Convert polyline to polygon if needed
                if (layer instanceof L.Polyline && !(layer instanceof L.Polygon)) {
                    let latlngs = layer.getLatLngs();
                    console.log('Polyline detected with', latlngs.length, 'points');
                    if (latlngs.length > 2) {
                        latlngs.push(latlngs[0]);
                        map.removeLayer(layer);
                        layer = L.polygon(latlngs, {
                            color: 'blue'
                        });
                        console.log('Converted polyline to polygon');
                    }
                }

                // Get room name
                const name = prompt("Masukkan nama ruangan:");
                console.log('Room name entered:', name);
                
                // Only proceed if name is provided and not empty
                if (name && name.trim() !== '' && name !== 'null') {
                    // Store room name on layer
                    layer._roomName = name.trim();
                    console.log('Stored room name on layer:', layer._roomName);
                    
                    // Add visible label
                    let center = layer.getBounds().getCenter();
                    console.log('Layer center:', center);
                    
                    const labelMarker = L.marker(center, {
                        opacity: 0
                    }).addTo(map).bindTooltip(name.trim(), {
                        permanent: true,
                        direction: "center",
                        className: "map-label"
                    }).openTooltip();
                    
                    // Store label reference for cleanup
                    layer._labelMarker = labelMarker;
                    
                    // Add invisible tooltip for hover
                    layer.bindTooltip(name.trim(), {
                        permanent: false
                    });
                    
                    console.log('Added label and tooltip for room:', name.trim());
                    
                    // Add to drawn items
                    drawnItems.addLayer(layer);
                    console.log('Added layer to drawnItems, total layers now:', drawnItems.getLayers().length);
                    
                    updateHiddenInput();
                } else {
                    console.log('No valid room name provided, removing layer');
                    // Remove the layer if no name provided
                    map.removeLayer(layer);
                }
            });

            // Handle edits and removals
            map.on('pm:edit', e => {
                console.log('pm:edit event triggered', e);
                updateHiddenInput();
            });
            
            map.on('pm:remove', e => {
                console.log('pm:remove event triggered', e);
                // Remove associated label marker
                if (e.layer._labelMarker) {
                    map.removeLayer(e.layer._labelMarker);
                    console.log('Removed label marker');
                }
                updateHiddenInput();
            });

            // Load existing data
            function loadExistingData() {
                console.log('Loading existing data...');
                const hiddenInput = document.getElementById(inputId);
                let oldData = hiddenInput ? hiddenInput.value : '';
                console.log('Existing data:', oldData);
                
                if (oldData && oldData !== '{"type":"FeatureCollection","features":[]}') {
                    try {
                        const geojson = JSON.parse(oldData);
                        console.log('Parsed existing GeoJSON:', geojson);
                        
                        if (geojson.features && Array.isArray(geojson.features)) {
                            console.log('Loading', geojson.features.length, 'features');
                            
                            geojson.features.forEach((feature, index) => {
                                console.log('Loading feature', index, feature);
                                
                                const layer = L.geoJSON(feature).getLayers()[0];
                                console.log('Created layer from feature:', layer);
                                
                                if (layer && feature.properties && feature.properties.name) {
                                    // Store room name
                                    layer._roomName = feature.properties.name;
                                    console.log('Restored room name:', feature.properties.name);
                                    
                                    // Add visible label
                                    let center = layer.getBounds().getCenter();
                                    const labelMarker = L.marker(center, {
                                        opacity: 0
                                    }).addTo(map).bindTooltip(feature.properties.name, {
                                        permanent: true,
                                        direction: "center",
                                        className: "map-label"
                                    }).openTooltip();
                                    
                                    layer._labelMarker = labelMarker;
                                    
                                    // Add hover tooltip
                                    layer.bindTooltip(feature.properties.name, {
                                        permanent: false
                                    });
                                    
                                    console.log('Added label for restored room:', feature.properties.name);
                                }
                                
                                if (layer) {
                                    drawnItems.addLayer(layer);
                                    console.log('Added restored layer to drawnItems');
                                }
                            });
                            
                            console.log('Finished loading existing data, total layers:', drawnItems.getLayers().length);
                        }
                    } catch (e) {
                        console.error("Error loading floor plan data:", e);
                    }
                } else {
                    console.log('No existing data to load');
                }
            }

            // Load existing data after map is ready
            setTimeout(loadExistingData, 100);
            
            // Add form submission monitoring
            setTimeout(() => {
                const form = document.querySelector('form');
                if (form) {
                    console.log('Form found, adding submission listener');
                    
                    // Add before submit handler
                    form.addEventListener('submit', function(e) {
                        console.log('FORM SUBMISSION DETECTED!');
                        
                        // Force update one last time
                        updateHiddenInput();
                        
                        // Wait a bit for the update to take effect
                        setTimeout(() => {
                            const formData = new FormData(form);
                            console.log('Form data at submission:');
                            let foundLayout = false;
                            for (let [key, value] of formData.entries()) {
                                console.log('  ', key, '=', value);
                                if (key.includes('layout') || key === fieldName) {
                                    foundLayout = true;
                                    console.log('*** LAYOUT FIELD FOUND:', key, '=', value);
                                }
                            }
                            
                            if (!foundLayout) {
                                console.error('*** LAYOUT FIELD NOT FOUND IN FORM DATA! ***');
                                
                                // Try to add it manually
                                const hiddenInput = document.getElementById(inputId);
                                if (hiddenInput && hiddenInput.value !== '{"type":"FeatureCollection","features":[]}') {
                                    console.log('Attempting to add field manually...');
                                    
                                    // Create a new hidden input as fallback
                                    const fallbackInput = document.createElement('input');
                                    fallbackInput.type = 'hidden';
                                    fallbackInput.name = fieldName;
                                    fallbackInput.value = hiddenInput.value;
                                    form.appendChild(fallbackInput);
                                    
                                    console.log('Added fallback input:', fallbackInput.name, '=', fallbackInput.value);
                                }
                            }
                        }, 50);
                    });
                } else {
                    console.log('Form not found yet');
                }
            }, 500);
            
            console.log('FloorPlan initialization complete for:', inputId);
        });
    </script>
</div>