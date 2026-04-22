<?php

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Models\Field;
use App\Models\CropType;
use App\Models\FieldCrop;

new #[Layout('layouts.app')] class extends Component
{
    #[\Livewire\Attributes\Url]
    public $currentPage = 'field-list';

    public $name, $area_hectares, $soil_type, $description;
    public $location_polygon = null; // JSON 

    public $crop_field_id, $crop_type_id, $season_year, $planted_at, $harvested_at;

    public $filterFieldId = null;
    public $filterSeasonYear;

    public $editingId = null;
    public $editingCropId = null;

    public function mount()
    {
        abort_unless(auth()->user()->can('manage_fields'), 403);
        $this->filterSeasonYear = date('Y');
    }

    public function setPage($page)
    {
        $this->currentPage = $page;
        $this->reset([
            'name', 'area_hectares', 'soil_type', 'description', 'location_polygon',
            'crop_field_id', 'crop_type_id', 'season_year', 'planted_at', 'harvested_at',
        ]);
        $this->editingId = null;
        $this->editingCropId = null;
        $this->filterSeasonYear = date('Y');

        if ($page === 'field-create') {
        $this->dispatch('init-map', polygon: $this->location_polygon);
    }
    }

    public function cancel()
    {
        $this->setPage(str_replace('-create', '-list', $this->currentPage));
    }

    
    public function updatePolygon($geojson)
    {
        $this->location_polygon = $geojson;
    }

    public function saveField()
    {
        abort_unless(auth()->user()->can('manage_fields'), 403);

        $this->validate([
            'name'           => 'required|min:2',
            'area_hectares'  => 'required|numeric|min:0.01',
            'soil_type'      => 'nullable|string|max:100',
            'description'    => 'nullable|string',
        ], [
            'required'       => 'A(z) :attribute mező kitöltése kötelező!',
            'numeric'        => 'A(z) :attribute mezőbe csak számot írhat!',
            'min.numeric'    => 'A(z) :attribute nem lehet kevesebb, mint :min!',
            'min.string'     => 'A(z) :attribute legalább :min karakter hosszú legyen!',
        ], [
            'name'           => 'Megnevezés',
            'area_hectares'  => 'Terület (ha)',
            'soil_type'      => 'Talaj típusa',
            'description'    => 'Leírás',
        ]);

        $data = [
            'name'             => $this->name,
            'area_hectares'    => $this->area_hectares,
            'soil_type'        => $this->soil_type,
            'description'      => $this->description,
            'location_polygon' => $this->location_polygon,
        ];

        if ($this->editingId) {
            Field::find($this->editingId)->update($data);
        } else {
            Field::create($data);
        }

        $this->setPage('field-list');
    }

    public function editField($id)
    {
        abort_unless(auth()->user()->can('manage_fields'), 403);

        $this->editingId = $id;
        $field = Field::find($id);

        if (!$field) return;

        $this->name             = $field->name;
        $this->area_hectares    = $field->area_hectares;
        $this->soil_type        = $field->soil_type;
        $this->description      = $field->description;
        $this->location_polygon = $field->location_polygon
            ? (is_string($field->location_polygon) ? $field->location_polygon : json_encode($field->location_polygon))
            : null;

        $this->currentPage = 'field-create';
        $this->dispatch('init-map', polygon: $this->location_polygon);
    }

    public function saveCrop()
    {
        abort_unless(auth()->user()->can('manage_fields'), 403);

        $this->validate([
            'crop_field_id'  => 'required|exists:fields,id',
            'crop_type_id'   => 'required|exists:crop_types,id',
            'season_year'    => 'required|integer|min:2000|max:2100',
            'planted_at'     => 'nullable|date',
            'harvested_at'   => 'nullable|date|after_or_equal:planted_at',
        ], [
            'required'            => 'A(z) :attribute mező kitöltése kötelező!',
            'exists'              => 'A kiválasztott :attribute érvénytelen!',
            'integer'             => 'A(z) :attribute egész szám legyen!',
            'after_or_equal'      => 'A betakarítás dátuma nem lehet korábbi az ültetésnél!',
        ], [
            'crop_field_id'  => 'Föld',
            'crop_type_id'   => 'Növény',
            'season_year'    => 'Szezon éve',
            'planted_at'     => 'Ültetés dátuma',
            'harvested_at'   => 'Betakarítás dátuma',
        ]);

        $data = [
            'field_id'      => $this->crop_field_id,
            'crop_type_id'  => $this->crop_type_id,
            'season_year'   => $this->season_year,
            'planted_at'    => $this->planted_at,
            'harvested_at'  => $this->harvested_at,
        ];
        
        if (!$this->editingCropId) {
            $unharvestedExists = FieldCrop::where('field_id', $this->crop_field_id)
                ->whereNull('harvested_at')
                ->exists();

            if ($unharvestedExists) {
                $this->addError('crop_field_id', 'Ezen a földön még van be nem takarított növény! Előbb rögzítse a betakarítás dátumát.');
                return;
            }
        } else {
            $currentCrop = FieldCrop::find($this->editingCropId);

            if ($currentCrop->field_id != $this->crop_field_id) {
                $unharvestedExists = FieldCrop::where('field_id', $this->crop_field_id)
                    ->whereNull('harvested_at')
                    ->exists();

                if ($unharvestedExists) {
                    $this->addError('crop_field_id', 'Ezen a földön még van be nem takarított növény! Előbb rögzítse a betakarítás dátumát.');
                    return;
                }
            }
        }

        if ($this->editingCropId) {
            FieldCrop::find($this->editingCropId)->update($data);
        } else {
            FieldCrop::create($data);
        }

        $this->setPage('crop-list');
    }

    public function editCrop($id)
    {
        abort_unless(auth()->user()->can('manage_fields'), 403);

        $this->editingCropId = $id;
        $crop = FieldCrop::find($id);

        if (!$crop) return;

        $this->crop_field_id = $crop->field_id;
        $this->crop_type_id  = $crop->crop_type_id;
        $this->season_year   = $crop->season_year;
        $this->planted_at    = $crop->planted_at?->format('Y-m-d');
        $this->harvested_at  = $crop->harvested_at?->format('Y-m-d');
        $this->currentPage   = 'crop-create';
    }

    public function with()
    {
        $fields     = collect();
        $cropRows   = collect();

        if ($this->currentPage === 'field-list') {
            $fields = Field::with(['latestCrop.crop'])->withCount('crops')->latest()->get();
        }

        if ($this->currentPage === 'crop-list') {
            $query = FieldCrop::with(['field', 'crop'])->orderBy('planted_at', 'desc')->latest();
            if ($this->filterFieldId) {
                $query->where('field_id', $this->filterFieldId);
            }
            if ($this->filterSeasonYear) {
                $query->where('season_year', $this->filterSeasonYear);
            }
            $cropRows = $query->get();
        }

        return [
            'fields'     => $fields,
            'cropRows'   => $cropRows,
            'allFields'  => Field::orderBy('name')->get(),
            'cropTypes'  => CropType::orderBy('name')->get(),
        ];
    }
}; ?>

<div class="py-6 h-screen flex flex-col bg-yellow-50/30">
    <div class="max-w-[98%] mx-auto w-full flex-1">
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg flex h-[calc(100vh-140px)] border border-gray-200">

            <div class="w-72 border-r border-gray-200 bg-gray-50/50 p-6 flex-shrink-0">
                <h3 class="font-black text-green-800 mb-8 uppercase tracking-widest text-lg border-b-2 border-green-700 pb-2">Föld Kezelő</h3>

                <nav class="space-y-6">
                    <div class="space-y-2">
                        <p class="text-[11px] font-bold text-gray-800 uppercase tracking-tighter">Földek</p>
                        <div class="grid grid-cols-2 gap-2">
                            <button wire:click="setPage('field-list')" class="text-[10px] font-bold py-2 px-3 rounded bg-slate-800 text-white hover:bg-slate-700 transition">Listázás</button>
                            <button wire:click="setPage('field-create')" class="text-[10px] font-bold py-2 px-3 rounded bg-green-700 text-white hover:bg-green-600 transition">➕ Új föld</button>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <p class="text-[11px] font-bold text-gray-800 uppercase tracking-tighter">Növények / Szezonok</p>
                        <div class="grid grid-cols-2 gap-2">
                            <button wire:click="setPage('crop-list')" class="text-[10px] font-bold py-2 px-3 rounded bg-slate-800 text-white hover:bg-slate-700 transition">Listázás</button>
                            <button wire:click="setPage('crop-create')" class="text-[10px] font-bold py-2 px-3 rounded bg-green-700 text-white hover:bg-green-600 transition">➕ Új szezon</button>
                        </div>
                    </div>
                </nav>
            </div>

            <div class="flex-1 overflow-y-auto p-10 bg-white">
                @if($currentPage == 'field-create')
                    <div class="max-w-4xl mx-auto shadow-sm border border-gray-100 p-8 rounded-2xl">
                        <h2 class="text-3xl font-black mb-8 italic uppercase text-green-700">
                            {{ $editingId ? 'Föld módosítása' : 'Új föld rögzítése' }}
                        </h2>

                        <form wire:submit.prevent="saveField" class="grid grid-cols-2 gap-8">
                            <div class="col-span-1">
                                <x-label value="Megnevezés" />
                                <x-input wire:model="name" class="w-full mt-1 bg-gray-50 focus:bg-white" placeholder="Homoki dűlő" />
                                <x-input-error for="name" class="mt-1 font-bold italic" />
                            </div>

                            <div class="col-span-1">
                                <x-label value="Terület (hektár)" />
                                <x-input type="number" step="0.01" wire:model="area_hectares" class="w-full mt-1" placeholder="12.50" />
                                <x-input-error for="area_hectares" class="mt-1 font-bold italic" />
                            </div>

                            <div class="col-span-1">
                                <x-label value="Talaj típusa" />
                                <select wire:model="soil_type" class="w-full mt-1 border-gray-300 rounded-md shadow-sm">
                                    <option value="">— Válasszon —</option>
                                    <option value="Homok">Homok</option>
                                    <option value="Vályog">Vályog</option>
                                    <option value="Agyag">Agyag</option>
                                    <option value="Homokos vályog">Homokos vályog</option>
                                    <option value="Agyagos vályog">Agyagos vályog</option>
                                    <option value="Tőzeg">Tőzeg</option>
                                </select>
                                <x-input-error for="soil_type" class="mt-1 font-bold italic" />
                            </div>

                            <div class="col-span-1">
                                <x-label value="Megjegyzés" />
                                <textarea wire:model="description" rows="3"
                                    class="w-full mt-1 border-gray-300 rounded-md shadow-sm bg-gray-50 focus:bg-white text-sm"
                                    placeholder="Egyéb megjegyzések..."></textarea>
                                <x-input-error for="description" class="mt-1 font-bold italic" />
                            </div>

                            <div class="col-span-2 border-t pt-6">
                                <x-label value="Terület bejelölése a térképen (opcionális)" />
                                <p class="text-xs text-gray-400 mt-1 mb-2">A poligon eszközzel rajzolja körbe a területet.</p>

                                <div
                                    wire:ignore
                                    x-data="{
                                        map: null,
                                        drawnItems: null,
                                        init() {
                                            this.map = L.map(this.$refs.mapEl).setView([47.1918, 19.4953], 8);
                                            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                                attribution: '© OpenStreetMap contributors'
                                            }).addTo(this.map);

                                            this.drawnItems = new L.FeatureGroup();
                                            this.map.addLayer(this.drawnItems);

                                            var existingPolygon = {{ $location_polygon ?? 'null' }};
                                            if (existingPolygon) {
                                                try {
                                                    var geoData = typeof existingPolygon === 'string' ? JSON.parse(existingPolygon) : existingPolygon;
                                                    var layer = L.geoJSON(geoData);
                                                    layer.eachLayer((l) => this.drawnItems.addLayer(l));
                                                    this.map.fitBounds(layer.getBounds(), { padding: [40, 40] });
                                                } catch(e) {}
                                            }

                                            var drawControl = new L.Control.Draw({
                                                edit: { featureGroup: this.drawnItems },
                                                draw: {
                                                    polygon:      { shapeOptions: { color: '#16a34a' } },
                                                    polyline:     false,
                                                    rectangle:    false,
                                                    circle:       false,
                                                    marker:       false,
                                                    circlemarker: false,
                                                }
                                            });
                                            this.map.addControl(drawControl);

                                            this.map.on(L.Draw.Event.CREATED, (e) => {
                                                this.drawnItems.clearLayers();
                                                this.drawnItems.addLayer(e.layer);
                                                $wire.updatePolygon(JSON.stringify(this.drawnItems.toGeoJSON()));
                                            });

                                            this.map.on(L.Draw.Event.EDITED, () => {
                                                $wire.updatePolygon(JSON.stringify(this.drawnItems.toGeoJSON()));
                                            });

                                            this.map.on(L.Draw.Event.DELETED, () => {
                                                $wire.updatePolygon(null);
                                            });

                                            setTimeout(() => this.map.invalidateSize(), 300);
                                        }
                                    }"
                                    x-init="init()"
                                >
                                    <div x-ref="mapEl" class="w-full rounded-xl border border-gray-200" style="height: 420px;"></div>
                                </div>

                                @if($location_polygon)
                                    <p class="text-xs text-green-600 mt-2 font-bold">✓ Terület bejelölve</p>
                                @endif
                            </div>

                            <div class="col-span-2 flex justify-end gap-3 pt-6 border-t">
                                <button type="button" wire:click="cancel()" class="px-6 py-2 border rounded-lg text-gray-600 hover:bg-gray-50">Mégse</button>
                                <button type="submit" class="px-8 py-2 bg-green-700 text-white font-bold rounded-lg hover:bg-green-800 shadow-lg">ADATOK MENTÉSE</button>
                            </div>
                        </form>
                    </div>

                    <script>
                        window.addEventListener('init-map', function (event) {
                            setTimeout(function () {
                                var mapEl = document.getElementById('field-map');
                                if (!mapEl) return;

                                if (mapEl._leaflet_id) {
                                    mapEl._leaflet_id = null;
                                    mapEl.innerHTML = '';
                                }

                                var map = L.map('field-map').setView([47.1918, 19.4953], 8);

                                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                    attribution: '© OpenStreetMap contributors'
                                }).addTo(map);

                                var drawnItems = new L.FeatureGroup();
                                map.addLayer(drawnItems);

                                var existingPolygon = event.detail.polygon ?? null;
                                if (existingPolygon) {
                                    try {
                                        var geoData = typeof existingPolygon === 'string'
                                            ? JSON.parse(existingPolygon)
                                            : existingPolygon;
                                        var layer = L.geoJSON(geoData);
                                        layer.eachLayer(function(l) { drawnItems.addLayer(l); });
                                        map.fitBounds(layer.getBounds(), { padding: [40, 40] });
                                    } catch(e) { console.error('Polygon hiba:', e); }
                                }

                                var drawControl = new L.Control.Draw({
                                    edit: { featureGroup: drawnItems },
                                    draw: {
                                        polygon:      { shapeOptions: { color: '#16a34a' } },
                                        polyline:     false,
                                        rectangle:    false,
                                        circle:       false,
                                        marker:       false,
                                        circlemarker: false,
                                    }
                                });
                                map.addControl(drawControl);

                                function savePolygon() {
                                    Livewire.dispatch('updatePolygon', { geojson: JSON.stringify(drawnItems.toGeoJSON()) });
                                }

                                map.on(L.Draw.Event.CREATED, function (e) {
                                    drawnItems.clearLayers();
                                    drawnItems.addLayer(e.layer);
                                    savePolygon();
                                });
                                map.on(L.Draw.Event.EDITED, savePolygon);
                                map.on(L.Draw.Event.DELETED, function () {
                                    Livewire.dispatch('updatePolygon', { geojson: null });
                                });

                                setTimeout(function () { map.invalidateSize(); }, 250);
                            }, 200);
                        });
                    </script>
                @endif

                @if($currentPage == 'field-list')
                    <div class="w-full animate-in fade-in duration-500">
                        <div class="flex justify-between items-end mb-8 border-b-4 border-gray-800 pb-2">
                            <h2 class="text-4xl font-black text-gray-800 italic uppercase">Földek</h2>
                        </div>

                        <div class="bg-white rounded-xl overflow-hidden shadow-2xl border border-gray-100">
                            <table class="w-full text-left border-collapse">
                                <thead class="bg-slate-900 text-white uppercase text-[11px] tracking-widest">
                                    <tr>
                                        <th class="px-6 py-4">Megnevezés</th>
                                        <th class="px-6 py-4 text-center">Terület</th>
                                        <th class="px-6 py-4">Talaj</th>
                                        <th class="px-6 py-4 text-center">Növény</th>
                                        <th class="px-6 py-4 text-center">Térképadat</th>
                                        <th class="px-6 py-4"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @forelse($fields as $field)
                                        <tr class="hover:bg-green-50/50 transition duration-150">
                                            <td class="px-6 py-5">
                                                <div class="text-lg font-black text-gray-900 leading-none">{{ $field->name }}</div>
                                                @if($field->description)
                                                    <div class="text-xs text-gray-400 mt-1 truncate max-w-xs">{{ $field->description }}</div>
                                                @endif
                                            </td>
                                            <td class="px-6 py-5 text-center">
                                                <span class="text-xl font-black text-gray-800">{{ number_format($field->area_hectares, 2, ',', ' ') }}</span>
                                                <span class="text-[10px] text-gray-400 uppercase ml-1">ha</span>
                                            </td>
                                            <td class="px-6 py-5">
                                                @if($field->soil_type)
                                                    <span class="text-xs bg-amber-50 text-amber-700 font-bold px-2 py-1 rounded">{{ $field->soil_type }}</span>
                                                @else
                                                    <span class="text-gray-300 text-xs italic">—</span>
                                                @endif
                                            </td>
                                           <td class="px-6 py-5">
                                                @if($field->latestCrop?->crop)
                                                    <div class="font-bold text-gray-800">{{ $field->latestCrop->crop->name }}</div>
                                                    @if($field->latestCrop->crop->variety)
                                                        <div class="text-xs text-green-600">{{ $field->latestCrop->crop->variety }}</div>
                                                    @endif
                                                    <div class="text-xs text-gray-400">{{ $field->latestCrop->season_year }}</div>
                                                @else
                                                    <span class="text-gray-300 text-xs italic">—</span>
                                                @endif
                                            </td>
                                            <td class="px-6 py-5 text-center">
                                                @if($field->location_polygon)
                                                    <span class="text-green-600 font-bold text-xs">✓ Van</span>
                                                @else
                                                    <span class="text-gray-300 text-xs italic">Nincs</span>
                                                @endif
                                            </td>
                                            <td class="px-6 py-5 text-right text-gray-300 hover:text-green-600 cursor-pointer"
                                                wire:click="editField({{ $field->id }})">
                                                <svg class="w-6 h-6 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                </svg>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="px-6 py-20 text-center text-gray-400 italic">Nincs rögzített föld.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                @if($currentPage == 'crop-create')
                    <div class="max-w-2xl mx-auto shadow-sm border border-gray-100 p-8 rounded-2xl">
                        <h2 class="text-3xl font-black mb-8 italic uppercase text-green-700">
                            {{ $editingCropId ? 'Szezon módosítása' : 'Új szezon rögzítése' }}
                        </h2>

                        <form wire:submit.prevent="saveCrop" class="grid grid-cols-2 gap-8">
                            <div class="col-span-2">
                                <x-label value="Föld" />
                                <select wire:model="crop_field_id" class="w-full mt-1 border-gray-300 rounded-md shadow-sm">
                                    <option value="">— Válasszon földet —</option>
                                    @foreach($allFields as $field)
                                        <option value="{{ $field->id }}">{{ $field->name }} ({{ number_format($field->area_hectares, 2, ',', ' ') }} ha)</option>
                                    @endforeach
                                </select>
                                <x-input-error for="crop_field_id" class="mt-1 font-bold italic" />
                            </div>

                            <div class="col-span-1">
                                <x-label value="Növény" />
                                <select wire:model="crop_type_id" class="w-full mt-1 border-gray-300 rounded-md shadow-sm">
                                    <option value="">— Válasszon növényt —</option>
                                    @foreach($cropTypes as $ct)
                                        <option value="{{ $ct->id }}">{{ $ct->name }}{{ $ct->variety ? ' — ' . $ct->variety : '' }}</option>
                                    @endforeach
                                </select>
                                <x-input-error for="crop_type_id" class="mt-1 font-bold italic" />
                            </div>

                            <div class="col-span-1">
                                <x-label value="Szezon éve" />
                                <x-input type="number" wire:model="season_year" class="w-full mt-1" placeholder="{{ date('Y') }}" min="2000" max="2100" />
                                <x-input-error for="season_year" class="mt-1 font-bold italic" />
                            </div>

                            <div class="col-span-1">
                                <x-label value="Ültetés dátuma" />
                                <x-input type="date" wire:model="planted_at" class="w-full mt-1" />
                                <x-input-error for="planted_at" class="mt-1 font-bold italic" />
                            </div>

                            <div class="col-span-1">
                                <x-label value="Betakarítás dátuma" />
                                <x-input type="date" wire:model="harvested_at" class="w-full mt-1" />
                                <x-input-error for="harvested_at" class="mt-1 font-bold italic" />
                            </div>

                            <div class="col-span-2 flex justify-end gap-3 pt-6 border-t">
                                <button type="button" wire:click="cancel()" class="px-6 py-2 border rounded-lg text-gray-600 hover:bg-gray-50">Mégse</button>
                                <button type="submit" class="px-8 py-2 bg-green-700 text-white font-bold rounded-lg hover:bg-green-800 shadow-lg">ADATOK MENTÉSE</button>
                            </div>
                        </form>
                    </div>
                @endif

                @if($currentPage == 'crop-list')
                    <div class="w-full animate-in fade-in duration-500">
                        <div class="flex justify-between items-end mb-8 border-b-4 border-gray-800 pb-2">
                            <h2 class="text-4xl font-black text-gray-800 italic uppercase">Növények & Szezonok</h2>
                        </div>

                        <div class="flex items-center gap-3 mb-4 flex-wrap">
                            <label class="text-[10px] font-bold text-gray-500 uppercase tracking-widest italic">Szezon:</label>
                            <select wire:model.live="filterSeasonYear" class="text-sm border-gray-300 rounded-lg shadow-sm focus:border-green-500 focus:ring-green-500 bg-gray-50">
                                <option value="">Összes év</option>
                                @foreach(range(date('Y'), 2020) as $year)
                                    <option value="{{ $year }}">{{ $year }}</option>
                                @endforeach
                            </select>

                            <label class="text-[10px] font-bold text-gray-500 uppercase tracking-widest italic ml-4">Földterület:</label>
                            <select wire:model.live="filterFieldId" class="text-sm border-gray-300 rounded-lg shadow-sm focus:border-green-500 focus:ring-green-500 bg-gray-50">
                                <option value="">Összes föld</option>
                                @foreach($allFields as $field)
                                    <option value="{{ $field->id }}">{{ $field->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="bg-white rounded-xl overflow-hidden shadow-2xl border border-gray-100">
                            <table class="w-full text-left border-collapse">
                                <thead class="bg-slate-900 text-white uppercase text-[11px] tracking-widest">
                                    <tr>
                                        <th class="px-6 py-4">Föld</th>
                                        <th class="px-6 py-4">Növény</th>
                                        <th class="px-6 py-4 text-center">Vetés</th>
                                        <th class="px-6 py-4 text-center">Betakarítás</th>
                                        <th class="px-6 py-4 text-center">Státusz</th>
                                        <th class="px-6 py-4"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @forelse($cropRows as $crop)
                                        <tr class="hover:bg-green-50/50 transition duration-150">
                                            <td class="px-6 py-5">
                                                <div class="font-black text-gray-900">{{ $crop->field->name }}</div>
                                                <div class="text-xs text-gray-400">{{ number_format($crop->field->area_hectares, 2, ',', ' ') }} ha</div>
                                            </td>
                                            <td class="px-6 py-5">
                                                <div class="font-bold text-gray-800">{{ $crop->crop->name }}</div>
                                                @if($crop->crop->variety)
                                                    <div class="text-xs text-green-600">{{ $crop->crop->variety }}</div>
                                                @endif
                                            </td>
                                            <td class="px-6 py-5 text-center text-sm text-gray-600">
                                                {{ $crop->planted_at ? \Carbon\Carbon::parse($crop->planted_at)->format('Y. m. d.') : '—' }}
                                            </td>
                                            <td class="px-6 py-5 text-center text-sm text-gray-600">
                                                {{ $crop->harvested_at ? \Carbon\Carbon::parse($crop->harvested_at)->format('Y. m. d.') : '—' }}
                                            </td>
                                            <td class="px-6 py-5 text-center">
                                                @if($crop->harvested_at)
                                                    <span class="inline-block px-3 py-1 rounded-full text-[10px] font-black uppercase bg-gray-100 text-gray-600">Betakarítva</span>
                                                @else
                                                    <span class="inline-block px-3 py-1 rounded-full text-[10px] font-black uppercase bg-green-100 text-green-700">Növekszik</span>
                                                @endif
                                            </td>
                                            <td class="px-6 py-5 text-right text-gray-300 hover:text-green-600 cursor-pointer"
                                                wire:click="editCrop({{ $crop->id }})">
                                                <svg class="w-6 h-6 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                </svg>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="px-6 py-20 text-center text-gray-400 italic">Ezen feltételekkel nincs rendelkezésre álló adat.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

            </div>
        </div>
    </div>
</div>