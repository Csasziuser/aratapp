<?php

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Attributes\Computed;
use App\Models\Task;
use App\Models\TaskType;
use App\Models\TaskStatus;
use App\Models\Field;
use App\Models\Vehicle;
use App\Models\Implement;
use App\Models\User;
use App\Models\AssetStatus;

new #[Layout('layouts.app')] class extends Component
{
    #[Url]
    public $currentPage = 'task-create';

    public $step = 1;

    public $planned_start;
    public $planned_end;
    public $field_id;
    public $task_type_id;
    public $implement_id;
    public $vehicle_id;
    public $user_id;
    public $notes;

    public $editingId = null;

    public function mount()
    {
        abort_unless(auth()->user()->can('manage_tasks'), 403);
    }


    public function nextStep()
    {
        $this->validateStep();
        $this->step++;
    }

    public function prevStep()
    {
        $this->step--;
    }

    public function goToStep($step)
    {
        if ($step < $this->step) {
            if ($step <= 1) { $this->resetFrom(1); }
            if ($step <= 2) { $this->resetFrom(2); }
            if ($step <= 3) { $this->resetFrom(3); }
            if ($step <= 4) { $this->resetFrom(4); }
            if ($step <= 5) { $this->resetFrom(5); }
            $this->step = $step;
        }
    }

    private function resetFrom($step)
    {
        match($step) {
            1 => $this->reset(['field_id', 'task_type_id', 'implement_id', 'vehicle_id', 'user_id', 'notes']),
            2 => $this->reset(['task_type_id', 'implement_id', 'vehicle_id', 'user_id', 'notes']),
            3 => $this->reset(['implement_id', 'vehicle_id', 'user_id', 'notes']),
            4 => $this->reset(['vehicle_id', 'user_id', 'notes']),
            5 => $this->reset(['user_id', 'notes']),
            default => null,
        };
    }

    private function validateStep()
    {
        match($this->step) {
            1 => $this->validate([
                'planned_start' => 'required|date',
            ], [
                'required' => 'A(z) :attribute mező kitöltése kötelező!',
                'date'     => 'Érvényes dátumot adjon meg!',
            ], [
                'planned_start' => 'Tervezett kezdés',
            ]),
            2 => $this->validate([
                'field_id' => 'required|exists:fields,id',
            ], [
                'required' => 'A(z) :attribute mező kitöltése kötelező!',
            ], [
                'field_id' => 'Föld',
            ]),
            3 => $this->validate([
                'task_type_id' => 'required|exists:task_types,id',
            ], [
                'required' => 'A(z) :attribute mező kitöltése kötelező!',
            ], [
                'task_type_id' => 'Tevékenység',
            ]),
            4 => $this->needsImplement()
                ? $this->validate([
                    'implement_id' => 'required|exists:implements,id',
                ], [
                    'required' => 'A(z) :attribute mező kitöltése kötelező!',
                ], [
                    'implement_id' => 'Eszköz',
                ])
                : null,
            5 => $this->validate([
                'vehicle_id' => 'required|exists:vehicles,id',
            ], [
                'required' => 'A(z) :attribute mező kitöltése kötelező!',
            ], [
                'vehicle_id' => 'Jármű',
            ]),
            default => null,
        };
    }


    public function needsImplement(): bool
    {
        if (!$this->task_type_id) return false;
        $taskType = TaskType::with('allowedImplementTypes')->find($this->task_type_id);
        return $taskType && $taskType->allowedImplementTypes->count() > 0;
    }

    public function getSelectedField()
    {
        return $this->field_id ? Field::find($this->field_id) : null;
    }

    public function getSelectedTaskType()
    {
        return $this->task_type_id ? TaskType::find($this->task_type_id) : null;
    }

    public function getSelectedImplement()
    {
        return $this->implement_id ? Implement::with('type')->find($this->implement_id) : null;
    }

    public function getSelectedVehicle()
    {
        return $this->vehicle_id ? Vehicle::with('type')->find($this->vehicle_id) : null;
    }

    public function getSelectedWorker()
    {
        return $this->user_id ? User::find($this->user_id) : null;
    }


    public function saveTask()
    {
        abort_unless(auth()->user()->can('manage_tasks'), 403);

        $this->validate([
            'planned_start' => 'required|date',
            'field_id'      => 'required|exists:fields,id',
            'task_type_id'  => 'required|exists:task_types,id',
            'vehicle_id'    => 'required|exists:vehicles,id',
            'user_id'       => 'required|exists:users,id',
            'implement_id'  => $this->needsImplement() ? 'required|exists:implements,id' : 'nullable',
            'planned_end'   => 'nullable|date|after_or_equal:planned_start',
            'notes'         => 'nullable|string|max:1000',
        ], [
            'required'       => 'A(z) :attribute mező kitöltése kötelező!',
            'after_or_equal' => 'A befejezés nem lehet korábbi a kezdésnél!',
        ], [
            'planned_start' => 'Tervezett kezdés',
            'field_id'      => 'Föld',
            'task_type_id'  => 'Tevékenység',
            'vehicle_id'    => 'Jármű',
            'user_id'       => 'Munkás',
            'implement_id'  => 'Eszköz',
            'planned_end'   => 'Tervezett befejezés',
            'notes'         => 'Megjegyzés',
        ]);

        $status = TaskStatus::where('slug', 'tervezett')->first();

        Task::create([
            'task_type_id' => $this->task_type_id,
            'status_id'    => $status->id,
            'user_id'      => $this->user_id,
            'field_id'     => $this->field_id,
            'vehicle_id'   => $this->vehicle_id,
            'implement_id' => $this->implement_id,
            'planned_start'=> $this->planned_start,
            'planned_end'  => $this->planned_end,
            'notes'        => $this->notes,
        ]);

        $munkaban = AssetStatus::where('slug', 'munkaban')->first();
        if ($munkaban && $this->vehicle_id) {
            Vehicle::find($this->vehicle_id)->update(['status_id' => $munkaban->id]);
        }

        if ($munkaban && $this->implement_id) {
            Implement::find($this->implement_id)->update(['status_id' => $munkaban->id]);
        }

        $this->reset(['step', 'planned_start', 'planned_end', 'field_id', 'task_type_id',
                      'implement_id', 'vehicle_id', 'user_id', 'notes']);
        $this->step = 1;

        session()->flash('success', 'Feladat sikeresen létrehozva!');
        $this->currentPage = 'task-list';
    }


    public function with()
    {
        $busyVehicleIds = collect();
        $busyUserIds    = collect();

        if ($this->planned_start) {
            $date = \Carbon\Carbon::parse($this->planned_start)->toDateString();

            $busyVehicleIds = Task::whereNotIn('status_id', 
                TaskStatus::whereIn('slug', ['befejezett', 'torolve', 'megszakitott'])->pluck('id')
            )->whereDate('planned_start', $date)
             ->whereNotNull('vehicle_id')
             ->pluck('vehicle_id');

            $busyUserIds = Task::whereNotIn('status_id',
                TaskStatus::whereIn('slug', ['befejezett', 'torolve', 'megszakitott'])->pluck('id')
            )->whereDate('planned_start', $date)
             ->pluck('user_id');
        }

        $fields = Field::orderBy('name')->get();

        $taskTypes = TaskType::with('allowedImplementTypes')->orderBy('name')->get();

        $implements = collect();
        if ($this->task_type_id && $this->needsImplement()) {
            $taskType = TaskType::with('allowedImplementTypes')->find($this->task_type_id);
            $allowedTypeIds = $taskType->allowedImplementTypes->pluck('id');
                $implements = Implement::with(['type', 'status', 'images'])
                ->whereIn('implement_type_id', $allowedTypeIds)
                ->where('status_id', AssetStatus::where('slug', 'aktiv')->first()?->id)
                ->orderBy('brand')
                ->get();
        }

        $vehicles = collect();
        if ($this->task_type_id) {
            $minPower = $this->implement_id
                ? (Implement::find($this->implement_id)?->min_power_required_hp ?? 0)
                : 0;

            $vehicles = Vehicle::with(['type', 'status'])
                ->where('engine_power_hp', '>=', $minPower)
                ->whereNotIn('id', $busyVehicleIds)
                ->where('status_id', AssetStatus::where('slug', 'aktiv')->first()?->id)
                ->orderBy('brand')
                ->get();
        }

        $workers = collect();
        if ($this->task_type_id) {
            $taskType = TaskType::with('requiredLicenses')->find($this->task_type_id);
            $requiredLicenseIds = $taskType->requiredLicenses->pluck('id');

            $workers = User::role('worker')
                ->whereNotIn('id', $busyUserIds)
                ->when($requiredLicenseIds->isNotEmpty(), function ($q) use ($requiredLicenseIds) {
                    $q->whereHas('userLicenses', function ($q2) use ($requiredLicenseIds) {
                        $q2->whereIn('license_type_id', $requiredLicenseIds)
                           ->where(function ($q3) {
                               $q3->whereNull('expires_at')
                                  ->orWhere('expires_at', '>=', now()->toDateString());
                           });
                    }, '>=', $requiredLicenseIds->count());
                })
                ->with('userLicenses.licenseType')
                ->orderBy('name')
                ->get();
        }

        return [
            'fields'    => $fields,
            'taskTypes' => $taskTypes,
            'implements'=> $implements,
            'vehicles'  => $vehicles,
            'workers'   => $workers,
        ];
    }
}; ?>

<div class="py-6 min-h-screen bg-yellow-50/30">
    <div class="max-w-[98%] mx-auto">

        @if(session('success'))
            <div class="mb-4 p-4 bg-green-50 border border-green-200 rounded-xl text-green-800 font-bold">
                {{ session('success') }}
            </div>
        @endif

        @if($currentPage == 'task-create')
            <div class="flex gap-6 items-start">

                <div class="flex-1">
                    <div class="bg-white shadow-xl rounded-2xl border border-gray-200 overflow-hidden">

                        <div class="bg-slate-900 px-8 py-5 flex items-center justify-between">
                            <h2 class="text-white font-black text-xl uppercase tracking-widest italic">Új feladat</h2>
                            <div class="flex items-center gap-2">
                                @foreach(range(1, 6) as $s)
                                    <button
                                        wire:click="goToStep({{ $s }})"
                                        @if($s >= $step) disabled @endif
                                        class="w-8 h-8 rounded-full text-xs font-black transition
                                            {{ $step == $s ? 'bg-green-500 text-white' : ($s < $step ? 'bg-green-700 text-white cursor-pointer hover:bg-green-600' : 'bg-slate-700 text-slate-400 cursor-not-allowed') }}">
                                        {{ $s }}
                                    </button>
                                    @if($s < 6)
                                        <div class="w-4 h-0.5 {{ $s < $step ? 'bg-green-600' : 'bg-slate-700' }}"></div>
                                    @endif
                                @endforeach
                            </div>
                        </div>

                        <div class="p-8">

                            @if($step == 1)
                                <div class="animate-in fade-in duration-300">
                                    <h3 class="text-2xl font-black text-gray-800 mb-2">Mikor történik a munka?</h3>
                                    <p class="text-sm text-gray-400 mb-8">A dátum alapján csak az aznap szabad gépeket és munkásokat fogjuk listázni.</p>

                                    <div class="max-w-sm">
                                        <x-label value="Tervezett kezdés" />
                                        <input
                                            x-data
                                            x-init="flatpickr($el, {
                                                enableTime: true,
                                                dateFormat: 'Y-m-d H:i',
                                                time_24hr: true,
                                                locale: 'hu',
                                                minDate: 'today',
                                            })"
                                            wire:model="planned_start"
                                            type="text"
                                            placeholder="Válasszon dátumot és időpontot..."
                                            class="w-full mt-1 border-gray-300 rounded-md shadow-sm text-sm"
                                            readonly
                                        />
                                        <x-input-error for="planned_start" class="mt-1 font-bold italic" />
                                    </div>

                                    <div class="max-w-sm mt-6">
                                        <x-label value="Tervezett befejezés (opcionális)" />
                                        <input
                                            x-data
                                            x-init="flatpickr($el, {
                                                enableTime: true,
                                                dateFormat: 'Y-m-d H:i',
                                                time_24hr: true,
                                                locale: 'hu',
                                                minDate: 'today',
                                            })"
                                            wire:model="planned_end"
                                            type="text"
                                            placeholder="Opcionális..."
                                            class="w-full mt-1 border-gray-300 rounded-md shadow-sm text-sm"
                                            readonly
                                        />
                                        <x-input-error for="planned_end" class="mt-1 font-bold italic" />
                                    </div>
                                </div>
                            @endif

                            @if($step == 2)
                                <div class="animate-in fade-in duration-300">
                                    <h3 class="text-2xl font-black text-gray-800 mb-2">Melyik földterületen?</h3>
                                    <p class="text-sm text-gray-400 mb-8">Válassza ki azt a táblát ahol a munkát végzik.</p>

                                    <div class="grid grid-cols-2 gap-3">
                                        @foreach($fields as $field)
                                            <button type="button"
                                                wire:click="$set('field_id', {{ $field->id }})"
                                                class="p-4 border-2 rounded-xl text-left transition
                                                    {{ $field_id == $field->id
                                                        ? 'border-green-500 bg-green-50'
                                                        : 'border-gray-200 hover:border-green-300 hover:bg-green-50/50' }}">
                                                <div class="font-black text-gray-900">{{ $field->name }}</div>
                                                <div class="text-sm text-gray-500 mt-1">
                                                    {{ number_format($field->area_hectares, 2, ',', ' ') }} ha
                                                    @if($field->soil_type) · {{ $field->soil_type }} @endif
                                                </div>
                                                @if($field->latestCrop?->crop)
                                                    <div class="text-xs text-green-600 mt-1 font-bold">
                                                        {{ $field->latestCrop->crop->name }}
                                                        @if($field->latestCrop->crop->variety)
                                                            — {{ $field->latestCrop->crop->variety }}
                                                        @endif
                                                    </div>
                                                @endif
                                            </button>
                                        @endforeach
                                    </div>
                                    <x-input-error for="field_id" class="mt-2 font-bold italic" />
                                </div>
                            @endif

                            @if($step == 3)
                                <div class="animate-in fade-in duration-300">
                                    <h3 class="text-2xl font-black text-gray-800 mb-2">Milyen munkát végeznek?</h3>
                                    <p class="text-sm text-gray-400 mb-8">A tevékenység meghatározza milyen eszköz és jogosítvány szükséges.</p>

                                    <div class="grid grid-cols-2 gap-3">
                                        @foreach($taskTypes as $taskType)
                                            <button type="button"
                                                wire:click="$set('task_type_id', {{ $taskType->id }})"
                                                class="p-4 border-2 rounded-xl text-left transition
                                                    {{ $task_type_id == $taskType->id
                                                        ? 'border-green-500 bg-green-50'
                                                        : 'border-gray-200 hover:border-green-300 hover:bg-green-50/50' }}">
                                                <div class="font-black text-gray-900">{{ $taskType->name }}</div>
                                            </button>
                                        @endforeach
                                    </div>
                                    <x-input-error for="task_type_id" class="mt-2 font-bold italic" />
                                </div>
                            @endif

                            @if($step == 4)
                                <div class="animate-in fade-in duration-300">
                                    @if($this->needsImplement())
                                        <h3 class="text-2xl font-black text-gray-800 mb-2">Melyik eszközzel?</h3>
                                        <p class="text-sm text-gray-400 mb-8">Csak az aktív, megfelelő típusú eszközök láthatók.</p>

                                        @if($implements->isEmpty())
                                            <div class="p-6 bg-amber-50 border border-amber-200 rounded-xl text-amber-800">
                                                <p class="font-bold">Nincs elérhető eszköz ehhez a tevékenységhez!</p>
                                                <p class="text-sm mt-1">Ellenőrizze az eszközök állapotát a Flotta kezelőben.</p>
                                            </div>
                                        @else
                                            <div class="grid grid-cols-2 gap-3">
                                                @foreach($implements as $implement)
                                                    <button type="button"
                                                        wire:click="$set('implement_id', {{ $implement->id }})"
                                                        class="p-4 border-2 rounded-xl text-left transition
                                                            {{ $implement_id == $implement->id
                                                                ? 'border-green-500 bg-green-50'
                                                                : 'border-gray-200 hover:border-green-300 hover:bg-green-50/50' }}">
                                                        <div class="flex gap-3 items-center">
                                                            <div class="flex-1">
                                                                <div class="font-black text-gray-900">{{ $implement->brand }} {{ $implement->model }}</div>
                                                                <div class="text-sm text-gray-500">{{ $implement->type?->name ?? '—' }}</div>
                                                                @if($implement->min_power_required_hp > 0)
                                                                    <div class="text-xs text-amber-600 mt-1 font-bold">
                                                                        Min. {{ $implement->min_power_required_hp }} LE szükséges
                                                                    </div>
                                                                @endif
                                                            </div>
                                                            @if($implement->images->first())
                                                                <div class="w-24 h-16 overflow-hidden bg-gray-100 flex-shrink-0">
                                                                    <img src="{{ asset('storage/' . $implement->images->first()->file_path) }}"
                                                                        class="w-full h-full object-cover">
                                                                </div>
                                                            @endif
                                                        </div>
                                                    </button>
                                                @endforeach
                                            </div>
                                        @endif
                                        <x-input-error for="implement_id" class="mt-2 font-bold italic" />
                                    @else
                                        <h3 class="text-2xl font-black text-gray-800 mb-4">Eszköz nem szükséges</h3>
                                        <p class="text-gray-500">Ez a tevékenység önjáró géppel végezhető, nem kell vontatott eszköz.</p>
                                    @endif
                                </div>
                            @endif

                            @if($step == 5)
                                <div class="animate-in fade-in duration-300">
                                    <h3 class="text-2xl font-black text-gray-800 mb-2">Melyik járművel?</h3>
                                    <p class="text-sm text-gray-400 mb-8">
                                        Csak az aktív, szabad, és elegendő teljesítményű járművek láthatók.
                                        @if($implement_id)
                                            Min. {{ Implement::find($implement_id)?->min_power_required_hp }} LE szükséges.
                                        @endif
                                    </p>

                                    @if($vehicles->isEmpty())
                                        <div class="p-6 bg-amber-50 border border-amber-200 rounded-xl text-amber-800">
                                            <p class="font-bold">Nincs elérhető jármű!</p>
                                            <p class="text-sm mt-1">Lehet hogy minden jármű foglalt ezen a napon, vagy nincs elegendő teljesítményű szabad gép.</p>
                                        </div>
                                    @else
                                        <div class="grid grid-cols-2 gap-3">
                                            @foreach($vehicles as $vehicle)
                                                <button type="button"
                                                    wire:click="$set('vehicle_id', {{ $vehicle->id }})"
                                                    class="p-4 border-2 rounded-xl text-left transition
                                                        {{ $vehicle_id == $vehicle->id
                                                            ? 'border-green-500 bg-green-50'
                                                            : 'border-gray-200 hover:border-green-300 hover:bg-green-50/50' }}">
                                                    <div class="flex gap-3 items-center">
                                                        <div class="flex-1">
                                                            <div class="font-black text-gray-900">{{ $vehicle->brand }} {{ $vehicle->model }}</div>
                                                            <div class="text-sm text-gray-500">{{ $vehicle->type->name }}</div>
                                                            <div class="text-xs font-bold text-green-700 mt-1">{{ $vehicle->engine_power_hp }} LE · {{ $vehicle->license_plate }}</div>
                                                        </div>
                                                        @if($vehicle->images->first())
                                                            <div class="w-24 h-16 overflow-hidden bg-gray-100 flex-shrink-0">
                                                                <img src="{{ asset('storage/' . $vehicle->images->first()->file_path) }}"
                                                                    class="w-full h-full object-cover">
                                                            </div>
                                                        @endif
                                                    </div>
                                                </button>
                                            @endforeach
                                        </div>
                                    @endif
                                    <x-input-error for="vehicle_id" class="mt-2 font-bold italic" />
                                </div>
                            @endif

                            @if($step == 6)
                                <div class="animate-in fade-in duration-300">
                                    <h3 class="text-2xl font-black text-gray-800 mb-2">Ki végzi a munkát?</h3>
                                    <p class="text-sm text-gray-400 mb-8">Csak az aktív, szabad, és megfelelő jogosítvánnyal rendelkező munkások láthatók.</p>

                                    @if($workers->isEmpty())
                                        <div class="p-6 bg-amber-50 border border-amber-200 rounded-xl text-amber-800">
                                            <p class="font-bold">Nincs elérhető munkás!</p>
                                            <p class="text-sm mt-1">Lehet hogy minden megfelelő munkás foglalt ezen a napon, vagy nincs megfelelő jogosítvánnyal rendelkező szabad munkás.</p>
                                        </div>
                                    @else
                                        <div class="grid grid-cols-2 gap-3 mb-8">
                                            @foreach($workers as $worker)
                                                <button type="button"
                                                    wire:click="$set('user_id', {{ $worker->id }})"
                                                    class="p-4 border-2 rounded-xl text-left transition
                                                        {{ $user_id == $worker->id
                                                            ? 'border-green-500 bg-green-50'
                                                            : 'border-gray-200 hover:border-green-300 hover:bg-green-50/50' }}">
                                                    <div class="flex items-center gap-3">
                                                        <div class="w-10 h-10 rounded-full overflow-hidden bg-gray-200 flex-shrink-0">
                                                            @if($worker->profile_photo_path)
                                                                <img src="{{ Storage::url($worker->profile_photo_path) }}"
                                                                     class="w-full h-full object-cover">
                                                            @else
                                                                <div class="w-full h-full flex items-center justify-center">
                                                                    <span class="text-gray-500 font-black">{{ strtoupper(substr($worker->name, 0, 1)) }}</span>
                                                                </div>
                                                            @endif
                                                        </div>
                                                        <div>
                                                            <div class="font-black text-gray-900">{{ $worker->name }}</div>
                                                            <div class="flex flex-wrap gap-1 mt-1">
                                                                @foreach($worker->userLicenses as $lic)
                                                                    <span class="text-[9px] bg-slate-100 text-slate-600 font-bold px-1.5 py-0.5 rounded">
                                                                        {{ $lic->licenseType->name }}
                                                                    </span>
                                                                @endforeach
                                                            </div>
                                                        </div>
                                                    </div>
                                                </button>
                                            @endforeach
                                        </div>
                                    @endif
                                    <x-input-error for="user_id" class="mt-2 font-bold italic" />

                                    <div class="border-t pt-6">
                                        <x-label value="Megjegyzés (opcionális)" />
                                        <textarea wire:model="notes" rows="4"
                                            class="w-full mt-1 border-gray-300 rounded-xl shadow-sm bg-gray-50 focus:bg-white text-sm"
                                            placeholder="Pl. gabonavetésnél: őszi búza, Mv Toldi fajta, 180 kg/ha vetőmagmennyiség..."></textarea>
                                        <x-input-error for="notes" class="mt-1 font-bold italic" />
                                    </div>
                                </div>
                            @endif

                            <div class="flex justify-between items-center mt-10 pt-6 border-t">
                                <button type="button"
                                    wire:click="{{ $step == 1 ? 'setPage(\'task-list\')' : 'prevStep()' }}"
                                    class="px-6 py-2 border rounded-lg text-gray-600 hover:bg-gray-50">
                                    {{ $step == 1 ? 'Mégse' : '← Vissza' }}
                                </button>

                                @if($step < 6)
                                    <button type="button" wire:click="nextStep()"
                                        @if($step == 4 && !$this->needsImplement() && !$implement_id) @endif
                                        class="px-8 py-2 bg-green-700 text-white font-bold rounded-lg hover:bg-green-800 shadow-lg">
                                        Következő →
                                    </button>
                                @else
                                    <button type="button" wire:click="saveTask()"
                                        @if(!$user_id) disabled @endif
                                        class="px-8 py-2 font-bold rounded-lg shadow-lg
                                            {{ $user_id ? 'bg-green-700 text-white hover:bg-green-800' : 'bg-gray-200 text-gray-400 cursor-not-allowed' }}">
                                        ✓ Feladat létrehozása
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="w-80 flex-shrink-0">
                    <div class="bg-white shadow-xl rounded-2xl border border-gray-200 overflow-hidden sticky top-6">
                        <div class="bg-green-700 px-6 py-4">
                            <h3 class="text-white font-black uppercase tracking-widest text-sm">Összefoglaló</h3>
                        </div>

                        <div class="p-6 space-y-4">
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0
                                    {{ $planned_start ? 'bg-green-100' : 'bg-gray-100' }}">
                                    <span class="text-sm">📅</span>
                                </div>
                                <div>
                                    <div class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Időpont</div>
                                    <div class="font-bold text-gray-800 text-sm">
                                        {{ $planned_start ? \Carbon\Carbon::parse($planned_start)->format('Y. m. d. H:i') : '—' }}
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0
                                    {{ $field_id ? 'bg-green-100' : 'bg-gray-100' }}">
                                    <span class="text-sm">🌾</span>
                                </div>
                                <div>
                                    <div class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Földterület</div>
                                    @if($this->getSelectedField())
                                        <div class="font-bold text-gray-800 text-sm">{{ $this->getSelectedField()->name }}</div>
                                        <div class="text-xs text-gray-400">{{ number_format($this->getSelectedField()->area_hectares, 2, ',', ' ') }} ha</div>

                                        @if($this->getSelectedField()->location_polygon)
                                        <div
                                            wire:ignore
                                            x-data="{
                                                init() {
                                                    this.$nextTick(() => {
                                                        var el = this.$refs.summaryMap;
                                                        if (!el || typeof L === 'undefined') return;
                                                        if (el._leaflet_id) { el._leaflet_id = null; el.innerHTML = ''; }

                                                        var map = L.map(el, {
                                                            zoomControl: false,
                                                            dragging: false,
                                                            scrollWheelZoom: false,
                                                            attributionControl: false
                                                        });

                                                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);

                                                        var polygon = {{ json_encode($this->getSelectedField()?->location_polygon) }};
                                                        if (polygon) {
                                                            try {
                                                                var geoData = typeof polygon === 'string' ? JSON.parse(polygon) : polygon;
                                                                var layer = L.geoJSON(geoData, { style: { color: '#16a34a', fillOpacity: 0.3 } }).addTo(map);
                                                                map.fitBounds(layer.getBounds(), { padding: [10, 10] });
                                                            } catch(e) { console.error(e); }
                                                        }
                                                        setTimeout(() => map.invalidateSize(), 200);
                                                    });
                                                }
                                            }"
                                            x-init="init()"
                                        >
                                            <div x-ref="summaryMap" class="w-full h-28 rounded-lg border border-gray-200 overflow-hidden" style="z-index:0;"></div>
                                        </div>
                                    @endif
                                    @else
                                        <div class="text-gray-400 text-sm">—</div>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0
                                    {{ $task_type_id ? 'bg-green-100' : 'bg-gray-100' }}">
                                    <span class="text-sm">⚙️</span>
                                </div>
                                <div>
                                    <div class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Tevékenység</div>
                                    <div class="font-bold text-gray-800 text-sm">{{ $this->getSelectedTaskType()?->name ?? '—' }}</div>
                                </div>
                            </div>

                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0
                                    {{ $implement_id ? 'bg-green-100' : 'bg-gray-100' }}">
                                    <span class="text-sm">🔧</span>
                                </div>
                                <div class="flex-1">
                                    <div class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Eszköz</div>
                                    @if($this->getSelectedImplement())
                                        <div class="flex gap-3 items-center mt-1">
                                            <div class="flex-1">
                                                <div class="font-bold text-gray-800 text-sm">
                                                    {{ $this->getSelectedImplement()->brand }} {{ $this->getSelectedImplement()->model }}
                                                </div>
                                                <div class="text-xs text-gray-400">{{ $this->getSelectedImplement()->type?->name ?? '—' }}</div>
                                            </div>
                                            @if($this->getSelectedImplement()->images->first())
                                                <div class="w-16 h-12 rounded-lg overflow-hidden bg-gray-100 flex-shrink-0">
                                                    <img src="{{ asset('storage/' . $this->getSelectedImplement()->images->first()->file_path) }}"
                                                        class="w-full h-full object-cover">
                                                </div>
                                            @endif
                                        </div>
                                    @elseif($task_type_id && !$this->needsImplement())
                                        <div class="text-xs text-gray-400 italic">Nem szükséges</div>
                                    @else
                                        <div class="text-gray-400 text-sm">—</div>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0
                                    {{ $vehicle_id ? 'bg-green-100' : 'bg-gray-100' }}">
                                    <span class="text-sm">🚜</span>
                                </div>
                                <div class="flex-1">
                                    <div class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Jármű</div>
                                    @if($this->getSelectedVehicle())
                                        <div class="flex gap-3 items-center mt-1">
                                            <div class="flex-1">
                                                <div class="font-bold text-gray-800 text-sm">
                                                    {{ $this->getSelectedVehicle()->brand }} {{ $this->getSelectedVehicle()->model }}
                                                </div>
                                                <div class="text-xs text-gray-400">{{ $this->getSelectedVehicle()->engine_power_hp }} LE · {{ $this->getSelectedVehicle()->license_plate }}</div>
                                            </div>
                                            @if($this->getSelectedVehicle()->images->first())
                                                <div class="w-16 h-12 rounded-lg overflow-hidden bg-gray-100 flex-shrink-0">
                                                    <img src="{{ asset('storage/' . $this->getSelectedVehicle()->images->first()->file_path) }}"
                                                        class="w-full h-full object-cover">
                                                </div>
                                            @endif
                                        </div>
                                    @else
                                        <div class="text-gray-400 text-sm">—</div>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0
                                    {{ $user_id ? 'bg-green-100' : 'bg-gray-100' }}">
                                    <span class="text-sm">👤</span>
                                </div>
                                <div>
                                    <div class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Munkás</div>
                                    @if($this->getSelectedWorker())
                                        <div class="flex items-center gap-2 mt-1">
                                            <div class="w-8 h-8 rounded-full overflow-hidden bg-gray-200 flex-shrink-0">
                                                @if($this->getSelectedWorker()->profile_photo_path)
                                                    <img src="{{ \Illuminate\Support\Facades\Storage::url($this->getSelectedWorker()->profile_photo_path) }}"
                                                         class="w-full h-full object-cover">
                                                @else
                                                    <div class="w-full h-full flex items-center justify-center">
                                                        <span class="text-gray-500 font-black text-xs">
                                                            {{ strtoupper(substr($this->getSelectedWorker()->name, 0, 1)) }}
                                                        </span>
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="font-bold text-gray-800 text-sm">{{ $this->getSelectedWorker()->name }}</div>
                                        </div>
                                    @else
                                        <div class="text-gray-400 text-sm">—</div>
                                    @endif
                                </div>
                            </div>

                            @if($notes)
                                <div class="border-t pt-4">
                                    <div class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Megjegyzés</div>
                                    <div class="text-sm text-gray-600 italic">{{ $notes }}</div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

            </div>
        @endif

    </div>
</div>