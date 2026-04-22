<?php

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Models\Vehicle;
use App\Models\VehicleType;
use App\Models\Implement;
use App\Models\ImplementType;
use App\Models\AssetStatus;
use Livewire\WithFileUploads;

new #[Layout('layouts.app')] class extends Component
{
    use WithFileUploads;

    #[\Livewire\Attributes\Url]
    public $currentPage = 'tractor-list';

    // Közös mezők
    public $brand, $model, $status_id = 1;
    
    // Jármű specifikus mezők
    public $license_plate, $vin_number, $engine_power_hp, $current_hours = 0;
    
    // Eszköz specifikus mezők
    public $serial_number, $min_power_required_hp, $implement_type_id;

    // Eszköz szűrése
    public $filterImplementTypeId = null;

    // Módosítás változói
    public $editingId = null;
    public $image;

    public function mount()
    {
        abort_unless(auth()->user()->can('manage_fleet'), 403);
    }

    public function setPage($page)
    {
        $this->currentPage = $page;
        $this->reset(['brand', 'model', 'license_plate', 'vin_number', 'engine_power_hp', 'current_hours', 'serial_number', 'min_power_required_hp', 'implement_type_id', 'image']);
        $this->status_id = 1; // Alapértelmezett: Aktívű
        $this->editingId = null;
    }

    public function saveAsset()
    {
        abort_unless(auth()->user()->hasAnyRole(['super-admin', 'logisztikus']),403);

        $this->validate([
            // Alapadatok
            'brand' => 'required|min:2',
            'model' => 'required',
            'status_id' => 'required|exists:asset_statuses,id',

            // Jármű specifikus 
            'license_plate' => str_contains($this->currentPage, 'implement')
                ? ''
                : 'string|max:15|unique:vehicles,license_plate,' . ($this->editingId ?? 'NULL'),

            'vin_number' => str_contains($this->currentPage, 'implement')
                ? ''
                : 'string|min:10|unique:vehicles,vin_number,' . ($this->editingId ?? 'NULL'),
                
            'engine_power_hp' => str_contains($this->currentPage, 'implement') 
                ? '' 
                : 'numeric|min:0|max:2000',
            'current_hours' => str_contains($this->currentPage, 'implement') 
                ? '' 
                : 'numeric|min:0',

            // Eszköz specifikus
            'serial_number' => str_contains($this->currentPage, 'implement')
                ? 'required|unique:implements,serial_number,' . ($this->editingId ?? 'NULL')
                : '',
                
            'implement_type_id' => str_contains($this->currentPage, 'implement') 
                ? 'required|exists:implement_types,id' 
                : '',
                
            'min_power_required_hp' => str_contains($this->currentPage, 'implement') 
                ? 'numeric|min:0'
                : '',
            'image' => 'nullable|image|max:2048',
        ], [
            'required' => 'A(z) :attribute mező kitöltése kötelező!',
            'unique' => 'Ez a(z) :attribute már szerepel a rendszerben!',
            'numeric' => 'A(z) :attribute mezőbe csak számot írhat!',
            'min.string' => 'A(z) :attribute legalább :min karakter hosszú legyen!',
            'min.numeric' => 'A(z) :attribute nem lehet kevesebb, mint :min!',
            'max.string' => 'A(z) :attribute nem lehet hosszabb, mint :max karakter!',
            'max.numeric' => 'A(z) :attribute nem lehet több, mint :max!',
            'exists' => 'A kiválasztott :attribute érvénytelen!',
        ],[
            'brand' => 'Gyártó',
            'model' => 'Típus/Modell',
            'status_id' => 'Állapot',
            'license_plate' => 'Rendszám',
            'vin_number' => 'Alvázszám',
            'engine_power_hp' => 'Teljesítmény',
            'current_hours' => 'Üzemóra',
            'serial_number' => 'Gyári szám',
            'implement_type_id' => 'Eszköz kategória',
            'min_power_required_hp' => 'Minimális vonóerő igény',
        ]);

        $typeName = match($this->currentPage) {
            'tractor-create' => 'Traktor',
            'truck-create' => 'Nyerges vontató',
            'self-propelled-create' => 'Önjáró munkagép',
            default => null
        };

        if ($this->editingId) {
            $asset = str_contains($this->currentPage, 'implement') 
                ? Implement::find($this->editingId) 
                : Vehicle::find($this->editingId);
                
            if ($typeName) {
                $type = VehicleType::where('name', $typeName)->first();
                
                $asset->update([
                    'vehicle_type_id' => $type->id,
                    'status_id' => $this->status_id,
                    'brand' => $this->brand,
                    'model' => $this->model,
                    'license_plate' => $this->license_plate,
                    'vin_number' => $this->vin_number,
                    'engine_power_hp' => $this->engine_power_hp,
                    'current_hours' => $this->current_hours,
                ]);
            } else {
                $asset->update([
                    'implement_type_id' => $this->implement_type_id,
                    'status_id' => $this->status_id,
                    'brand' => $this->brand,
                    'model' => $this->model,
                    'serial_number' => $this->serial_number,
                    'min_power_required_hp' => $this->min_power_required_hp,
                ]);
            }

            if ($this->image) {
                $path = $this->image->store('assets', 'public');

                $asset->images()->create([
                    'file_path'       => $path,
                    'file_name'       => $this->image->getClientOriginalName(),
                    'mime_type'       => $this->image->getMimeType(),
                    'size'            => $this->image->getSize(),
                    'collection_name' => 'profile_photo', 
                ]);
            }
        } else {
            if ($typeName) {
                $type = VehicleType::where('name', $typeName)->first();
                
                $asset = Vehicle::create([
                    'vehicle_type_id' => $type->id,
                    'status_id'       => $this->status_id,
                    'brand'           => $this->brand,
                    'model'           => $this->model,
                    'license_plate'   => $this->license_plate,
                    'vin_number'      => $this->vin_number,
                    'engine_power_hp' => $this->engine_power_hp,
                    'current_hours'   => $this->current_hours,
                ]);
            } else {
                $asset = Implement::create([
                    'implement_type_id'   => $this->implement_type_id,
                    'status_id'           => $this->status_id,
                    'brand'               => $this->brand,
                    'model'               => $this->model,
                    'serial_number'       => $this->serial_number,
                    'min_power_required_hp' => $this->min_power_required_hp,
                ]);
            }

            if ($this->image) {
                $path = $this->image->store('assets', 'public');
                $asset->images()->create([
                    'file_path'       => $path,
                    'file_name'       => $this->image->getClientOriginalName(),
                    'mime_type'       => $this->image->getMimeType(),
                    'size'            => $this->image->getSize(),
                    'collection_name' => 'profile_photo',
                ]);
            }
        }
    
        $this->setPage(str_replace('-create', '-list', $this->currentPage));
    }

    public function editAsset($id, $type)
    {
        abort_unless(auth()->user()->hasAnyRole(['super-admin', 'logisztikus']),403);

        $this->editingId = $id;

        $asset = ($type === 'implement')
            ? Implement::with('type')->find($id)
            : Vehicle::with('type')->find($id);

        if (!$asset) return;

        $this->brand    = $asset->brand;
        $this->model    = $asset->model;
        $this->status_id = $asset->status_id;

        if ($type === 'implement') {
            $this->currentPage          = 'implement-create';
            $this->serial_number        = $asset->serial_number;
            $this->implement_type_id    = $asset->implement_type_id;
            $this->min_power_required_hp = $asset->min_power_required_hp;
        } else {
            $this->currentPage = match($asset->type?->name) {
                'Traktor'           => 'tractor-create',
                'Nyerges vontató'   => 'truck-create',
                'Önjáró munkagép'   => 'self-propelled-create',
                default             => 'tractor-create',
            };
            $this->license_plate    = $asset->license_plate;
            $this->vin_number       = $asset->vin_number;
            $this->engine_power_hp  = $asset->engine_power_hp;
            $this->current_hours    = $asset->current_hours;
        }
    }

    public function with()
    {
        $items = collect();
        if (str_contains($this->currentPage, '-list')) {
            if ($this->currentPage == 'implement-list') {
                $query = Implement::with(['type', 'status', 'images']);
                if ($this->filterImplementTypeId) {
                    $query->where('implement_type_id', $this->filterImplementTypeId);
                }
                $items = $query->latest()->get();                
            } else {
                $typeName = match($this->currentPage) {
                    'tractor-list' => 'Traktor',
                    'truck-list' => 'Nyerges vontató',
                    'self-propelled-list' => 'Önjáró munkagép',
                };
                $typeId = VehicleType::where('name', $typeName)->first()?->id;
                $items = Vehicle::where('vehicle_type_id', $typeId)->with('status', 'images')->latest()->get();
            }
        }

        return [
            'items' => $items,
            'statuses' => AssetStatus::all(),
            'implementTypes' => ImplementType::all(),
        ];
    }

    public function cancel()
    {
        $this->setPage(str_replace('-create', '-list', $this->currentPage));
    }

}; ?>

<div class="py-6 h-screen flex flex-col bg-yellow-50/30">
    <div class="max-w-[98%] mx-auto w-full flex-1">
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg flex h-[calc(100vh-140px)] border border-gray-200">
            
            <div class="w-72 border-r border-gray-200 bg-gray-50/50 p-6 flex-shrink-0">
                <h3 class="font-black text-green-800 mb-8 uppercase tracking-widest text-lg border-b-2 border-green-700 pb-2">Flotta Kezelő</h3>
                
                <nav class="space-y-6">
                    @foreach([
                        'tractor'       => ['plural' => 'Traktorok',          'singular' => 'Traktor'],
                        'truck'         => ['plural' => 'Nyerges vontatók',   'singular' => 'Nyerges vontató'],
                        'self-propelled'=> ['plural' => 'Önjáró munkagépek',  'singular' => 'Önjáró munkagép'],
                        'implement'     => ['plural' => 'Munkaeszközök',      'singular' => 'Munkaeszköz'],
                    ] as $key => $labels)
                        <div class="space-y-2">
                            <p class="text-[11px] font-bold text-gray-800 uppercase tracking-tighter">{{ $labels['plural'] }}</p>
                            <div class="grid grid-cols-2 gap-2">
                                <button wire:click="setPage('{{ $key }}-list')" class="text-[10px] font-bold py-2 px-3 rounded bg-slate-800 text-white hover:bg-slate-700 transition">Listázás</button>
                                <button wire:click="setPage('{{ $key }}-create')" class="text-[10px] font-bold py-2 px-3 rounded bg-green-700 text-white hover:bg-green-600 transition">Új {{ $labels['singular'] }}</button>
                            </div>
                        </div>
                    @endforeach
                </nav>
            </div>

            <div class="flex-1 overflow-y-auto p-10 bg-white">
                @if(str_contains($currentPage, '-create'))
                    <div class="max-w-4xl mx-auto shadow-sm border border-gray-100 p-8 rounded-2xl">
                        <h2 class="text-3xl font-black text-gray-800 mb-8 italic uppercase text-green-700">Adatlap kitöltése</h2>
                        
                        <form wire:submit.prevent="saveAsset" class="grid grid-cols-2 gap-8">
                            <div class="col-span-1">
                                <x-label value="Gyártó / Márka" />
                                <x-input wire:model="brand" class="w-full mt-1 bg-gray-50 focus:bg-white" placeholder="John Deere" />
                                <x-input-error for="brand" class="mt-1 font-bold italic" />
                            </div>
                            <div class="col-span-1">
                                <x-label value="Modell / Típus" />
                                <x-input wire:model="model" class="w-full mt-1 bg-gray-50 focus:bg-white" placeholder="6150M" />
                                <x-input-error for="model" class="mt-1 font-bold italic" />
                            </div>

                            @if($currentPage == 'implement-create')
                                <div class="col-span-1">
                                    <x-label value="Eszköz kategória" />
                                    <select wire:model="implement_type_id" class="w-full mt-1 border-gray-300 rounded-md shadow-sm">
                                        <option value="">Válasszon típust...</option>
                                        @foreach($implementTypes as $type)
                                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error for="implement_type_id" class="mt-1 font-bold italic" />
                                </div>
                            @endif

                            <div class="col-span-1">
                                <x-label value="Aktuális állapot" />
                                <select wire:model="status_id" class="w-full mt-1 border-gray-300 rounded-md shadow-sm">
                                    @foreach($statuses as $status)
                                        <option value="{{ $status->id }}">{{ $status->name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error for="status_id" class="mt-1 font-bold italic" />
                            </div>

                            <div class="col-span-2 border-t pt-6 grid grid-cols-2 gap-8">
                                @if($currentPage != 'implement-create')
                                    <div>
                                        <x-label value="Rendszám" />
                                        <x-input wire:model="license_plate" class="w-full mt-1 font-mono uppercase" />
                                        <x-input-error for="license_plate" class="mt-1 font-bold italic" />
                                    </div>
                                    <div>
                                        <x-label value="Alvázszám (VIN)" />
                                        <x-input wire:model="vin_number" class="w-full mt-1 font-mono uppercase" />
                                        <x-input-error for="vin_number" class="mt-1 font-bold italic" />
                                    </div>
                                    <div>
                                        <x-label value="Teljesítmény (LE)" />
                                        <x-input type="number" wire:model="engine_power_hp" class="w-full mt-1" />
                                        <x-input-error for="engine_power_hp" class="mt-1 font-bold italic" />
                                    </div>
                                    <div>
                                        <x-label value="Aktuális üzemóra" />
                                        <x-input type="number" wire:model="current_hours" class="w-full mt-1" />
                                        <x-input-error for="current_hours" class="mt-1 font-bold italic" />
                                    </div>
                                @else
                                    <div>
                                        <x-label value="Gyári szám" />
                                        <x-input wire:model="serial_number" class="w-full mt-1 font-mono" />
                                        <x-input-error for="serial_number" class="mt-1 font-bold italic" />
                                    </div>
                                    <div>
                                        <x-label value="Min. vonóerő igény (LE)" />
                                        <x-input type="number" wire:model="min_power_required_hp" class="w-full mt-1" />
                                        <x-input-error for="min_power_required_hp" class="mt-1 font-bold italic" />
                                    </div>
                                @endif
                            </div>

                            <div class="col-span-2 border-t pt-6">
                                <x-label value="Kép feltöltése (opcionális)" />
                                <div class="mt-2 flex items-center gap-4">
                                    <label class="cursor-pointer flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-lg bg-gray-50 hover:bg-gray-100 text-sm text-gray-600 transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                                        </svg>
                                        Fájl kiválasztása
                                        <input type="file" wire:model="image" accept="image/*" class="hidden" />
                                    </label>

                                    @if($image)
                                        <img src="{{ $image->temporaryUrl() }}" class="w-16 h-16 object-cover rounded-lg border border-gray-200">
                                    @elseif($editingId)
                                        @php
                                            $currentAsset = str_contains($currentPage, 'implement')
                                                ? Implement::find($editingId)
                                                : Vehicle::find($editingId);
                                        @endphp
                                        @if($currentAsset?->images?->first())
                                            <img src="{{ asset('storage/' . $currentAsset->images->first()->file_path) }}"
                                                class="w-16 h-16 object-cover rounded-lg border border-gray-200">
                                            <span class="text-xs text-gray-400 italic">Jelenlegi kép</span>
                                        @endif
                                    @endif
                                </div>
                                <x-input-error for="image" class="mt-1 font-bold italic" />
                            </div>

                            <div class="col-span-2 flex justify-end gap-3 pt-6 border-t">
                                <button type="button" wire:click="cancel()" 
                                    class="px-6 py-2 border rounded-lg text-gray-600 hover:bg-gray-50">Mégse
                                </button>
                                <button type="submit" class="px-8 py-2 bg-green-700 text-white font-bold rounded-lg hover:bg-green-800 shadow-lg">ADATOK MENTÉSE</button>
                            </div>
                        </form>
                    </div>
                @endif

                @if(str_contains($currentPage, '-list'))
                    <div class="w-full animate-in fade-in duration-500">
                        <div class="flex justify-between items-end mb-8 border-b-4 border-gray-800 pb-2">
                            <h2 class="text-4xl font-black text-gray-800 italic uppercase">
                                {{ str_replace(['-list', 'tractor', 'truck', 'self-propelled', 'implement'], ['', 'Traktorok', 'Nyerges vontatók', 'Önjáró munkagépek', 'Eszközök'], $currentPage) }}
                            </h2>
                        </div>

                        @if($currentPage == 'implement-list')
                            <div class="flex items-center gap-3">
                                <label class="text-[10px] font-bold text-gray-500 uppercase tracking-widest italic">Szűrés kategóriára:</label>
                                <select wire:model.live="filterImplementTypeId" class="text-sm border-gray-300 rounded-lg shadow-sm focus:border-green-500 focus:ring-green-500 bg-gray-50">
                                    <option value="">Összes eszköz</option>
                                    @foreach($implementTypes as $type)
                                        <option value="{{ $type->id }}">{{ $type->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="bg-white rounded-xl overflow-hidden shadow-2xl border border-gray-100">
                            <table class="w-full text-left border-collapse">
                                <thead class="bg-slate-900 text-white uppercase text-[11px] tracking-widest">
                                    <tr>
                                        <th class="px-6 py-4"></th>
                                        <th class="px-6 py-4">Gép adatai</th>
                                        <th class="px-6 py-4">Azonosítók</th>
                                        <th class="px-6 py-4 text-center">Teljesítmény</th>
                                        <th class="px-6 py-4 text-center">Üzemóra / km - Állapot</th>
                                        <th class="px-6 py-4"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @forelse($items as $item)
                                        <tr class="hover:bg-green-50/50 transition duration-150">
                                            <td class="px-6 py-5 flex items-center gap-3">
                                                <div class="w-12 h-12 rounded-lg bg-gray-100 overflow-hidden border flex items-center justify-center">
                                                    @if($item->images && $item->images->count() > 0)
                                                        <img src="{{ asset('storage/' . $item->images->first()->file_path) }}" 
                                                            class="w-full h-full object-cover">
                                                    @else
                                                        <svg class="w-6 h-6 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                        </svg>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="px-6 py-5">
                                                <div class="text-lg font-black text-gray-900 leading-none">{{ $item->brand }}</div>
                                                <div class="text-sm text-green-700 font-medium">{{ $item->model }}</div>
                                                @if(isset($item->type))<span class="text-[9px] bg-gray-100 px-1 rounded uppercase text-gray-500">{{ $item->type->name }}</span>@endif
                                            </td>
                                            <td class="px-6 py-5 font-mono text-sm">
                                                <div class="font-bold text-slate-700">{{ $item->license_plate ?? $item->serial_number }}</div>
                                                <div class="text-[10px] text-gray-400">{{ $item->vin_number ?? '' }}</div>
                                            </td>
                                            <td class="px-6 py-5 text-center font-bold text-lg">
                                                {{ $item->engine_power_hp ?? $item->min_power_required_hp }} <span class="text-[10px] text-gray-400 uppercase">LE</span>
                                            </td>
                                            <td class="px-6 py-5 text-center">
                                                @if(isset($item->current_hours))
                                                    <div class="text-sm font-bold">{{ number_format($item->current_hours, 0, ',', ' ') }} óra/km</div>
                                                @endif
                                                <span class="inline-block mt-1 px-3 py-1 rounded-full text-[10px] font-black uppercase"
                                                    style="background-color: {{ $item->status->color_code ? $item->status->color_code . '33' : '#e5e7eb' }}; color: {{ $item->status->color_code ?? '#6b7280' }}">
                                                    {{ $item->status->name }}
                                                </span>
                                            </td>
                                            <td class="px-6 py-5 text-right text-gray-300 hover:text-green-600 cursor-pointer"
                                                wire:click="editAsset({{ $item->id }}, '{{ str_contains($currentPage, 'implement') ? 'implement' : 'vehicle' }}')">
                                                <svg class="w-6 h-6 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                </svg>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="px-6 py-20 text-center text-gray-400 italic">Nincs rögzített adat ebben a kategóriában.</td></tr>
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