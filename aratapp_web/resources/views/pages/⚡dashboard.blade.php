<?php

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Models\Task;
use App\Models\TaskStatus;
use App\Models\Vehicle;
use App\Models\User;
use App\Models\Field;
use Carbon\Carbon;

new #[Layout('layouts.app')] class extends Component
{
    public function mount()
    {
        abort_unless(auth()->check(), 403);
    }

    public function with()
    {
        $user = auth()->user();
        $today = Carbon::today();

        $nextTask = null;
        if ($user->hasRole('worker')) {
            $nextTask = Task::with(['type', 'field', 'vehicle', 'implement', 'status'])
                ->where('user_id', $user->id)
                ->whereHas('status', fn($q) => $q->whereIn('slug', ['tervezett', 'folyamatban']))
                ->where('planned_start', '>=', now())
                ->orderBy('planned_start')
                ->first();
        }

        $todayTasks   = collect();
        $busyVehicles = collect();

        $todayTasks = Task::with(['type', 'field', 'user', 'vehicle', 'status'])
            ->whereDate('planned_start', $today)
            ->orderBy('planned_start')
            ->get();

        $activeTodayTaskVehicleIds = Task::whereDate('planned_start', $today)
            ->whereHas('status', fn($q) => $q->whereNotIn('slug', ['befejezett', 'megszakitott', 'torolve']))
            ->whereNotNull('vehicle_id')
            ->pluck('vehicle_id')
            ->unique();

        $busyVehicles = Vehicle::with(['type', 'status'])
            ->whereIn('id', $activeTodayTaskVehicleIds)
            ->get();
        

        $stats = [];
        if ($user->hasRole('super-admin')) {
            $stats = [
                'total_workers'   => User::role('worker')->count(),
                'total_vehicles'  => Vehicle::count(),
                'active_vehicles' => Vehicle::whereHas('status', fn($q) => $q->where('slug', 'aktiv'))->count(),
                'total_fields'    => Field::count(),
                'today_tasks'     => Task::whereDate('planned_start', $today)->count(),
            ];
        }

        return [
            'nextTask'     => $nextTask,
            'todayTasks'   => $todayTasks,
            'busyVehicles' => $busyVehicles,
            'stats'        => $stats,
            'currentUser'  => $user,
        ];
    }
}; ?>

<div class="py-8 bg-yellow-50/30 min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="mb-8 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-black text-gray-900 italic uppercase">
                    Jó {{ now()->hour < 9 ? 'reggelt' : (now()->hour < 18 ? 'napot' : 'estét') }},
                    {{ $currentUser->name}}!
                </h1>
                <p class="text-gray-400 mt-1 text-sm">
                    {{ Carbon::now()->locale('hu')->isoFormat('Y. MMMM D., dddd') }}
                </p>
            </div>

            <div
                x-data="{
                    weather: null,
                    icon: null,
                    async fetchWeather() {
                        try {
                            const geo = await fetch('https://ipapi.co/json/').then(r => r.json());
                            const url = `https://api.open-meteo.com/v1/forecast?latitude=${geo.latitude}&longitude=${geo.longitude}&current=temperature_2m,weathercode,windspeed_10m&timezone=auto`;
                            const data = await fetch(url).then(r => r.json());
                            const c = data.current;
                            const code = c.weathercode;
                            let desc = 'Ismeretlen';
                            if (code === 0) desc = 'Derült';
                            else if (code <= 2) desc = 'Részben felhős';
                            else if (code <= 3) desc = 'Borult';
                            else if (code <= 49) desc = 'Ködös';
                            else if (code <= 59) desc = 'Szemerkélő eső';
                            else if (code <= 69) desc = 'Esős';
                            else if (code <= 79) desc = 'Havas';
                            else if (code <= 82) desc = 'Záporok';
                            else if (code <= 99) desc = 'Zivataros';
                            this.weather = {
                                temp: Math.round(c.temperature_2m),
                                desc: desc,
                                wind: Math.round(c.windspeed_10m),
                                city: geo.city
                            };
                        } catch(e) {}
                    }
                }"
                x-init="fetchWeather()"
                class="bg-white rounded-2xl border border-gray-200 shadow-sm px-6 py-4 min-w-48">
                <template x-if="weather">
                    <div class="flex items-center gap-4">
                        <div>
                            <div class="text-3xl font-black text-gray-900" x-text="weather.temp + '°C'"></div>
                            <div class="text-sm text-gray-500" x-text="weather.desc"></div>
                            <div class="text-xs text-gray-400 mt-1" x-text="'💨 ' + weather.wind + ' km/h · ' + weather.city"></div>
                        </div>
                    </div>
                </template>
                <template x-if="!weather">
                    <div class="text-sm text-gray-400 italic">Időjárás betöltés...</div>
                </template>
            </div>
        </div>

        @if($currentUser->hasRole('worker'))
            <div class="grid grid-cols-1 gap-6 mb-6">
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-8">
                    <h2 class="text-lg font-black text-gray-800 uppercase tracking-widest mb-6 border-b-2 border-green-700 pb-2">Következő feladatom</h2>

                    @if($nextTask)
                        <div class="flex gap-8 items-start">
                            <div class="flex-1 space-y-4">
                                <div>
                                    <div class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Tevékenység</div>
                                    <div class="text-2xl font-black text-green-700 mt-1">{{ $nextTask->type->name }}</div>
                                </div>

                                <div class="grid grid-cols-2 gap-6">
                                    <div>
                                        <div class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Időpont</div>
                                        <div class="font-bold text-gray-800 mt-1">{{ Carbon::parse($nextTask->planned_start)->format('Y. m. d.') }}</div>
                                        <div class="text-sm text-gray-500">{{ Carbon::parse($nextTask->planned_start)->format('H:i') }}</div>
                                    </div>
                                    <div>
                                        <div class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Földterület</div>
                                        <div class="font-bold text-gray-800 mt-1">{{ $nextTask->field->name }}</div>
                                        <div class="text-sm text-gray-500">{{ number_format($nextTask->field->area_hectares, 2, ',', ' ') }} ha</div>
                                    </div>
                                    @if($nextTask->vehicle)
                                        <div>
                                            <div class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Jármű</div>
                                            <div class="font-bold text-gray-800 mt-1">{{ $nextTask->vehicle->brand }} {{ $nextTask->vehicle->model }}</div>
                                            <div class="text-sm text-gray-500 font-mono">{{ $nextTask->vehicle->license_plate }}</div>
                                        </div>
                                    @endif
                                    @if($nextTask->implement)
                                        <div>
                                            <div class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Eszköz</div>
                                            <div class="font-bold text-gray-800 mt-1">{{ $nextTask->implement->brand }} {{ $nextTask->implement->model }}</div>
                                        </div>
                                    @endif
                                </div>

                                @if($nextTask->notes)
                                    <div class="bg-amber-50 border border-amber-200 rounded-xl p-4">
                                        <div class="text-[10px] font-bold text-amber-600 uppercase tracking-widest mb-1">Megjegyzés</div>
                                        <div class="text-sm text-amber-800">{{ $nextTask->notes }}</div>
                                    </div>
                                @endif

                                <div class="pt-2">
                                    <span class="inline-block px-4 py-1.5 rounded-full text-xs font-black uppercase
                                        {{ $nextTask->status->slug === 'folyamatban' ? 'bg-green-100 text-green-700' : 'bg-blue-100 text-blue-700' }}">
                                        {{ $nextTask->status->name }}
                                    </span>
                                    @if(Carbon::parse($nextTask->planned_start)->isToday())
                                        <span class="inline-block ml-2 px-4 py-1.5 rounded-full text-xs font-black uppercase bg-amber-100 text-amber-700">
                                            Ma esedékes!
                                        </span>
                                    @endif
                                </div>
                            </div>

                            @if($nextTask->vehicle?->images->first())
                                <div class="w-48 h-36 rounded-xl overflow-hidden border border-gray-200 flex-shrink-0">
                                    <img src="{{ asset('storage/' . $nextTask->vehicle->images->first()->file_path) }}"
                                         class="w-full h-full object-cover">
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="flex flex-col items-center justify-center py-16 text-gray-400">
                            <svg class="w-16 h-16 opacity-20 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                            <p class="text-lg font-light">Nincs közelgő feladatod.</p>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        
            <div class="grid grid-cols-3 gap-6 mb-6">
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 text-center">
                <div class="text-4xl font-black text-green-700">{{ $todayTasks->count() }}</div>
                <div class="text-sm text-gray-500 mt-1 uppercase tracking-widest font-bold">Mai feladat</div>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 text-center">
                <div class="text-4xl font-black text-slate-700">{{ $busyVehicles->count() }}</div>
                <div class="text-sm text-gray-500 mt-1 uppercase tracking-widest font-bold">Jármű úton</div>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 text-center">
                <div class="text-4xl font-black text-green-700">
                    {{ $todayTasks->filter(fn($t) => in_array($t->status->slug, ['befejezett']))->count() }}
                </div>
                <div class="text-sm text-gray-500 mt-1 uppercase tracking-widest font-bold">Befejezett feladat ma</div>
            </div>
        </div>

        @if($currentUser->hasRole('dispatcher') || $currentUser->hasRole('super-admin'))
            <div class="grid grid-cols-2 gap-6">
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
                    <h2 class="text-lg font-black text-gray-800 uppercase tracking-widest mb-4 border-b-2 border-green-700 pb-2">Mai feladatok</h2>
                    @forelse($todayTasks as $task)
                        <div class="flex items-center gap-4 py-3 border-b border-gray-100 last:border-0">
                            <div class="text-sm font-mono text-gray-400 w-12 flex-shrink-0">
                                {{ Carbon::parse($task->planned_start)->format('H:i') }}
                            </div>
                            <div class="flex-1">
                                <div class="font-bold text-gray-900 text-sm">{{ $task->type->name }}</div>
                                <div class="text-xs text-gray-400">{{ $task->field->name }} · {{ $task->user->name }}</div>
                            </div>
                            <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-black uppercase
                                {{ $task->status->slug === 'folyamatban' ? 'bg-green-100 text-green-700' : 'bg-blue-100 text-blue-700' }}">
                                {{ $task->status->name }}
                            </span>
                        </div>
                    @empty
                        <div class="py-8 text-center text-gray-400 italic text-sm">Nincs mai feladat.</div>
                    @endforelse
                </div>

                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
                    <h2 class="text-lg font-black text-gray-800 uppercase tracking-widest mb-4 border-b-2 border-green-700 pb-2">Járművek munkában a mai napon:</h2>
                    @forelse($busyVehicles as $vehicle)
                        <div class="flex items-center gap-4 py-3 border-b border-gray-100 last:border-0">
                            <div class="w-10 h-10 rounded-lg overflow-hidden bg-gray-100 flex-shrink-0">
                                @if($vehicle->images->first())
                                    <img src="{{ asset('storage/' . $vehicle->images->first()->file_path) }}"
                                         class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full flex items-center justify-center">
                                        <svg class="w-5 h-5 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z" />
                                        </svg>
                                    </div>
                                @endif
                            </div>
                            <div class="flex-1">
                                <div class="font-bold text-gray-900 text-sm">{{ $vehicle->brand }} {{ $vehicle->model }}</div>
                                <div class="text-xs text-gray-400 font-mono">{{ $vehicle->license_plate }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center text-gray-400 italic text-sm">Nincs foglalt jármű ma.</div>
                    @endforelse
                </div>
            </div>
        @endif

        @if($currentUser->hasRole('logistics') || $currentUser->hasRole('hr-manager'))
            <div class="grid grid-cols-2 gap-6">
                @can('manage_fleet')
                    <a href="{{ route('fleet.index') }}"
                        class="bg-white rounded-2xl border-2 border-gray-200 shadow-sm p-8 hover:border-green-500 hover:bg-green-50/30 transition group">
                        <div class="flex items-center gap-4">
                            <div class="w-14 h-14 rounded-xl bg-slate-900 flex items-center justify-center group-hover:bg-green-700 transition">
                                <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0zM13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0" />
                                </svg>
                            </div>
                            <div>
                                <div class="font-black text-gray-900 text-lg">Flottakezelő</div>
                                <div class="text-sm text-gray-400">Járművek és eszközök kezelése</div>
                            </div>
                        </div>
                    </a>
                @endcan

                @can('manage_workers')
                    <a href="{{ route('workers.index') }}"
                        class="bg-white rounded-2xl border-2 border-gray-200 shadow-sm p-8 hover:border-green-500 hover:bg-green-50/30 transition group">
                        <div class="flex items-center gap-4">
                            <div class="w-14 h-14 rounded-xl bg-slate-900 flex items-center justify-center group-hover:bg-green-700 transition">
                                <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </div>
                            <div>
                                <div class="font-black text-gray-900 text-lg">HR Kezelő</div>
                                <div class="text-sm text-gray-400">Munkavállalók és jogosítványok</div>
                            </div>
                        </div>
                    </a>
                @endcan
            </div>
        @endif

        @if($currentUser->hasRole('super-admin') && !empty($stats))
            <div class="grid grid-cols-2 gap-4 mt-4">
                <div class="grid grid-cols-4 gap-4 mt-4">
                    @can('manage_fleet')
                    <a href="{{ route('fleet.index') }}" class="bg-white rounded-2xl border-2 border-gray-200 shadow-sm p-5 hover:border-green-500 hover:bg-green-50/30 transition group text-center">
                        <div class="w-10 h-10 rounded-xl bg-slate-900 flex items-center justify-center mx-auto mb-3 group-hover:bg-green-700 transition">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0zM13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0" />
                            </svg>
                        </div>
                        <div class="font-black text-gray-900 text-sm">Flottakezelő</div>
                    </a>
                    @endcan

                    @can('manage_fields')
                    <a href="{{ route('fields.index') }}" class="bg-white rounded-2xl border-2 border-gray-200 shadow-sm p-5 hover:border-green-500 hover:bg-green-50/30 transition group text-center">
                        <div class="w-10 h-10 rounded-xl bg-slate-900 flex items-center justify-center mx-auto mb-3 group-hover:bg-green-700 transition">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064" />
                            </svg>
                        </div>
                        <div class="font-black text-gray-900 text-sm">Földek</div>
                    </a>
                    @endcan

                    @can('manage_workers')
                    <a href="{{ route('workers.index') }}" class="bg-white rounded-2xl border-2 border-gray-200 shadow-sm p-5 hover:border-green-500 hover:bg-green-50/30 transition group text-center">
                        <div class="w-10 h-10 rounded-xl bg-slate-900 flex items-center justify-center mx-auto mb-3 group-hover:bg-green-700 transition">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                        <div class="font-black text-gray-900 text-sm">HR Kezelő</div>
                    </a>
                    @endcan

                    @can('manage_tasks')
                    <a href="{{ route('task.create') }}" class="bg-white rounded-2xl border-2 border-gray-200 shadow-sm p-5 hover:border-green-500 hover:bg-green-50/30 transition group text-center">
                        <div class="w-10 h-10 rounded-xl bg-slate-900 flex items-center justify-center mx-auto mb-3 group-hover:bg-green-700 transition">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                        </div>
                        <div class="font-black text-gray-900 text-sm">Új feladat</div>
                    </a>
                    @endcan
                </div>              
            </div>
        @endif

    </div>
</div>