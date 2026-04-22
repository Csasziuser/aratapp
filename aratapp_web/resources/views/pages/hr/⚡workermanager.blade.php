<?php

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Models\User;
use App\Models\License;
use App\Models\UserLicense;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

new #[Layout('layouts.app')] class extends Component
{
    #[\Livewire\Attributes\Url]
    public $currentPage = 'worker-list';

    public $name, $email, $phone, $birth_date, $taj_number, $tax_id, $address;
    public $temp_password;
    public $selectedRoles = [];

    public $lic_user_id, $lic_license_type_id, $lic_license_number, $lic_issued_at, $lic_expires_at;

    public $search = '';
    public $filterActive = '';

    public $editingId = null;
    public $editingLicId = null;

    public function mount()
    {
        abort_unless(auth()->user()->canAny(['manage_workers', 'view_workers']), 403);
    }

    public function setPage($page)
    {
        $this->currentPage = $page;
        $this->reset([
            'name', 'email', 'phone', 'birth_date', 'taj_number', 'tax_id',
            'address', 'temp_password', 'selectedRoles', 'lic_user_id', 'lic_license_type_id',
            'lic_license_number', 'lic_issued_at', 'lic_expires_at',
        ]);
        $this->editingId = null;
        $this->editingLicId = null;
    }

    public function cancel()
    {
        $this->setPage(str_replace('-create', '-list', $this->currentPage));
    }

    public function saveWorker()
    {
        abort_unless(auth()->user()->can('manage_workers'), 403);

        $uniqueEmailRule = $this->editingId
            ? 'unique:users,email,' . $this->editingId
            : 'unique:users,email';

        $uniqueTajRule = $this->editingId
            ? 'nullable|digits:9|unique:users,taj_number,' . $this->editingId
            : 'nullable|digits:9|unique:users,taj_number';

        $uniqueTaxRule = $this->editingId
            ? 'nullable|digits:10|unique:users,tax_id,' . $this->editingId
            : 'nullable|digits:10|unique:users,tax_id';

        $this->validate([
            'name'           => 'required|min:3',
            'email'          => ['required', 'email', $uniqueEmailRule],
            'phone'          => 'nullable|string|max:20',
            'birth_date'     => 'nullable|date|before:today',
            'selectedRoles' => 'required|array|min:1',
            'selectedRoles.*' => 'exists:roles,name',
            'taj_number'     => $uniqueTajRule,
            'tax_id'         => $uniqueTaxRule,
            'address'        => 'nullable|string|max:255',
        ], [
            'required'          => 'A(z) :attribute mező kitöltése kötelező!',
            'email'             => 'Érvényes email címet adjon meg!',
            'unique'            => 'Ez a(z) :attribute már szerepel a rendszerben!',
            'digits'            => 'A(z) :attribute pontosan :digits számjegyből álljon!',
            'before'            => 'A(z) :attribute nem lehet jövőbeli dátum!',
            'after_or_equal'    => 'A szerződés vége nem lehet korábbi a kezdeténél!',
        ], [
            'name'           => 'Név',
            'email'          => 'Email',
            'phone'          => 'Telefon',
            'birth_date'     => 'Születési dátum',
            'taj_number'     => 'TAJ szám',
            'tax_id'         => 'Adóazonosító',
            'address'        => 'Lakcím',
            'selectedRoles'  => 'Munkakör',
        ]);

        $data = [
            'name'           => $this->name,
            'email'          => $this->email,
            'phone'          => $this->phone,
            'birth_date'     => $this->birth_date,
            'taj_number'     => $this->taj_number,
            'tax_id'         => $this->tax_id,
            'address'        => $this->address,
        ];

        if ($this->editingId) {
            $user = User::find($this->editingId);
            $user->update($data);
            $user->syncRoles($this->selectedRoles);
        } else {
            $tempPass = $this->temp_password ?: Str::random(10);
            $user = User::create(array_merge($data, [
                'password'          => Hash::make($tempPass),
                'email_verified_at' => now(),
            ]));
            $user->syncRoles($this->selectedRoles);
            $this->temp_password = $tempPass;
            session()->flash('temp_password', $tempPass);
        }

        $this->setPage('worker-list');
    }

    public function editWorker($id)
    {
        abort_unless(auth()->user()->can('manage_workers'), 403);

        $this->editingId = $id;
        $user = User::find($id);
        if (!$user) return;

        $this->name           = $user->name;
        $this->email          = $user->email;
        $this->phone          = $user->phone;
        $this->birth_date     = $user->birth_date?->format('Y-m-d');
        $this->taj_number     = $user->taj_number;
        $this->tax_id         = $user->tax_id;
        $this->address        = $user->address;
        $this->currentPage    = 'worker-create';
        $this->selectedRoles = $user->roles->pluck('name')->toArray();
    }

    public function resetPassword($id)
    {
        abort_unless(auth()->user()->can('manage_workers'), 403);
        $user = User::find($id);
        if (!$user) return;

        $newPass = Str::random(10);
        $user->update(['password' => Hash::make($newPass)]);
        session()->flash('reset_password_' . $id, $newPass);
    }

    public function saveLicense()
    {
        abort_unless(auth()->user()->can('manage_workers'), 403);

        $uniqueRule = $this->editingLicId
            ? 'unique:user_licenses,license_number,' . $this->editingLicId
            : 'unique:user_licenses,license_number';

        $this->validate([
            'lic_user_id'         => 'required|exists:users,id',
            'lic_license_type_id' => 'required|exists:licenses,id',
            'lic_license_number'  => ['required', 'string', 'max:50', $uniqueRule],
            'lic_issued_at'       => 'nullable|date',
            'lic_expires_at'      => 'nullable|date|after_or_equal:lic_issued_at',
        ], [
            'required'       => 'A(z) :attribute mező kitöltése kötelező!',
            'unique'         => 'Ez az okmányszám már szerepel a rendszerben!',
            'after_or_equal' => 'A lejárat nem lehet korábbi a kiállítás dátumánál!',
            'exists'         => 'A kiválasztott :attribute érvénytelen!',
        ], [
            'lic_user_id'         => 'Munkavállaló',
            'lic_license_type_id' => 'Jogosítvány típusa',
            'lic_license_number'  => 'Okmányszám',
            'lic_issued_at'       => 'Kiállítás dátuma',
            'lic_expires_at'      => 'Lejárat dátuma',
        ]);

        $data = [
            'user_id'          => $this->lic_user_id,
            'license_type_id'  => $this->lic_license_type_id,
            'license_number'   => $this->lic_license_number,
            'issued_at'        => $this->lic_issued_at,
            'expires_at'       => $this->lic_expires_at,
        ];

        if ($this->editingLicId) {
            UserLicense::find($this->editingLicId)->update($data);
        } else {
            UserLicense::create($data);
        }

        $this->setPage('license-list');
    }

    public function editLicense($id)
    {
        abort_unless(auth()->user()->can('manage_workers'), 403);

        $this->editingLicId = $id;
        $lic = UserLicense::find($id);
        if (!$lic) return;

        $this->lic_user_id         = $lic->user_id;
        $this->lic_license_type_id = $lic->license_type_id;
        $this->lic_license_number  = $lic->license_number;
        $this->lic_issued_at       = $lic->issued_at;
        $this->lic_expires_at      = $lic->expires_at;
        $this->currentPage         = 'license-create';
    }

    public function with()
    {
        $workers    = collect();
        $licenses   = collect();

        if ($this->currentPage === 'worker-list') {
            $query = User::whereDoesntHave('roles', fn($q) => $q->where('name', 'super-admin'))
                ->with(['roles', 'userLicenses.licenseType']);

            if ($this->search) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                    ->orWhere('email', 'like', '%' . $this->search . '%')
                    ->orWhere('phone', 'like', '%' . $this->search . '%');
                });
            }

            $workers = $query->latest()->get();
        }

        if ($this->currentPage === 'license-list') {
            $licenses = UserLicense::with(['user', 'licenseType'])
                ->when($this->lic_user_id, fn($q) => $q->where('user_id', $this->lic_user_id))
                ->latest()
                ->get();
        }

        return [
            'workers'        => $workers,
            'licenses'       => $licenses,
            'allWorkers'     => User::whereDoesntHave('roles', fn($q) => $q->where('name', 'super-admin'))
                                ->orderBy('name')->get(),
            'licenseTypes'   => License::orderBy('name')->get(),
            'availableRoles' => Role::where('name', '!=', 'super-admin')
                                ->orderBy('name')->get(),
        ];
    }
}; ?>

<div class="py-6 h-screen flex flex-col bg-yellow-50/30">
    <div class="max-w-[98%] mx-auto w-full flex-1">
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg flex h-[calc(100vh-140px)] border border-gray-200">
            @can('manage_workers')
            <div class="w-72 border-r border-gray-200 bg-gray-50/50 p-6 flex-shrink-0">
                <h3 class="font-black text-green-800 mb-8 uppercase tracking-widest text-lg border-b-2 border-green-700 pb-2">HR</h3>
                
                <nav class="space-y-6">
                    <div class="space-y-2">
                        <p class="text-[11px] font-bold text-gray-800 uppercase tracking-tighter">Munkások</p>
                        <div class="grid grid-cols-2 gap-2">
                            <button wire:click="setPage('worker-list')" class="text-[10px] font-bold py-2 px-3 rounded bg-slate-800 text-white hover:bg-slate-700 transition">Listázás</button>
                            <button wire:click="setPage('worker-create')" class="text-[10px] font-bold py-2 px-3 rounded bg-green-700 text-white hover:bg-green-600 transition">Új munkavállaló</button>
                        </div>
                    </div>
                    
                    <div class="space-y-2">
                        <p class="text-[11px] font-bold text-gray-800 uppercase tracking-tighter">Jogosítványok</p>
                        <div class="grid grid-cols-2 gap-2">
                            <button wire:click="setPage('license-list')" class="text-[10px] font-bold py-2 px-3 rounded bg-slate-800 text-white hover:bg-slate-700 transition">Listázás</button>
                            <button wire:click="setPage('license-create')" class="text-[10px] font-bold py-2 px-3 rounded bg-green-700 text-white hover:bg-green-600 transition">Jogosítvánnyszerzés</button>
                        </div>
                    </div>
                    
                </nav>
            </div>
            @endcan
            <div class="flex-1 overflow-y-auto p-10 bg-white">
                @if(session('temp_password'))
                    <div class="mb-6 p-4 bg-amber-50 border border-amber-200 rounded-xl flex items-center gap-4">
                        <svg class="w-6 h-6 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                        </svg>
                        <div>
                            <p class="text-sm font-bold text-amber-800">Ideiglenes jelszó — jegyezze fel!</p>
                            <p class="font-mono text-lg font-black text-amber-900 tracking-widest">{{ session('temp_password') }}</p>
                        </div>
                    </div>
                @endif

                @if($currentPage == 'worker-create')
                <div class="max-w-6xl mx-auto">
                    <h2 class="text-3xl font-black mb-8 italic uppercase text-green-700">
                        {{ $editingId ? 'Munkavállaló módosítása' : 'Új munkavállaló rögzítése' }}
                    </h2>

                    <div class="flex gap-8 items-start">
                        <div class="w-56 flex-shrink-0">
                            <div class="shadow-sm border border-gray-100 rounded-2xl p-6 flex flex-col items-center gap-4">
                                @if($editingId)
                                    @php $editingUser = User::find($editingId); @endphp
                                    <div class="w-36 h-36 rounded-full overflow-hidden border-4 border-gray-100 shadow-md bg-gray-100">
                                        @if($editingUser?->profile_photo_path)
                                            <img src="{{ Storage::url($editingUser->profile_photo_path) }}"
                                                class="w-full h-full object-cover">
                                        @else
                                            <div class="w-full h-full flex items-center justify-center bg-gray-200">
                                                <span class="text-gray-500 font-black text-5xl">
                                                    {{ strtoupper(collect(explode(' ', $editingUser->name))->filter()->take(2)->map(fn($n) => substr($n, 0, 1))->join('')) }}
                                                </span>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="text-center">
                                        <div class="font-black text-gray-800 text-sm">{{ $name }}</div>
                                        <div class="text-xs text-gray-400 mt-1">{{ $email }}</div>
                                    </div>
                                    <div class="flex flex-wrap gap-1 justify-center">
                                        @foreach($editingUser?->roles ?? [] as $role)
                                            <span class="text-[9px] font-black uppercase px-2 py-0.5 rounded bg-green-100 text-green-700">
                                                {{ match($role->name) {
                                                    'hr-manager'  => 'HR',
                                                    'logistics'   => 'Logisztikus',
                                                    'dispatcher'  => 'Diszpécser',
                                                    'worker'      => 'Mezőgazdasági dolgozó',
                                                    default       => $role->name
                                                } }}
                                            </span>
                                        @endforeach
                                    </div>
                                    <p class="text-[10px] text-gray-400 text-center italic">A profilképet a munkavállaló a saját profiljában tudja módosítani.</p>
                                @else
                                    <div class="w-36 h-36 rounded-full bg-gray-100 border-4 border-dashed border-gray-200 flex items-center justify-center">
                                        <svg class="w-12 h-12 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                    </div>
                                    <p class="text-[10px] text-gray-400 text-center italic">A profilkép a regisztráció után állítható be.</p>
                                @endif
                            </div>
                        </div>

                        <div class="flex-1 shadow-sm border border-gray-100 p-8 rounded-2xl">
                            <form wire:submit.prevent="saveWorker" class="grid grid-cols-2 gap-8">

                                <div class="col-span-2">
                                    <p class="text-[11px] font-bold text-gray-500 uppercase tracking-widest mb-4 border-b pb-2">Személyes adatok</p>
                                </div>

                                <div>
                                    <x-label value="Teljes név" />
                                    <x-input wire:model="name" class="w-full mt-1" placeholder="Eszet Lenke" />
                                    <x-input-error for="name" class="mt-1 font-bold italic" />
                                </div>

                                <div>
                                    <x-label value="Email cím" />
                                    <x-input type="email" wire:model="email" class="w-full mt-1" placeholder="eszet.lenke@aratapp.hu" />
                                    <x-input-error for="email" class="mt-1 font-bold italic" />
                                </div>

                                <div>
                                    <x-label value="Telefonszám" />
                                    <x-input wire:model="phone" class="w-full mt-1 font-mono" placeholder="+36 30 123 4567" />
                                    <x-input-error for="phone" class="mt-1 font-bold italic" />
                                </div>

                                <div>
                                    <x-label value="Születési dátum" />
                                    <x-input type="date" wire:model="birth_date" class="w-full mt-1" />
                                    <x-input-error for="birth_date" class="mt-1 font-bold italic" />
                                </div>

                                <div>
                                    <x-label value="TAJ szám" />
                                    <x-input wire:model="taj_number" class="w-full mt-1 font-mono" placeholder="123456789" maxlength="9" />
                                    <x-input-error for="taj_number" class="mt-1 font-bold italic" />
                                </div>

                                <div>
                                    <x-label value="Adóazonosító jel" />
                                    <x-input wire:model="tax_id" class="w-full mt-1 font-mono" placeholder="8012345678" maxlength="10" />
                                    <x-input-error for="tax_id" class="mt-1 font-bold italic" />
                                </div>

                                <div class="col-span-2">
                                    <x-label value="Lakcím" />
                                    <x-input wire:model="address" class="w-full mt-1" placeholder="3300 Eger, Vasút utca 1." />
                                    <x-input-error for="address" class="mt-1 font-bold italic" />
                                </div>

                                @if(!$editingId)
                                    <div class="col-span-2 bg-amber-50 border border-amber-200 rounded-xl p-4">
                                        <p class="text-[11px] font-bold text-amber-700 uppercase tracking-widest mb-2">Ideiglenes jelszó</p>
                                        <x-input wire:model="temp_password" class="w-full font-mono" placeholder="Hagyja üresen az automatikus generáláshoz" />
                                        <p class="text-xs text-amber-600 mt-1">Ha üresen hagyja, a rendszer automatikusan generál egy 10 karakteres jelszót.</p>
                                    </div>
                                @endif

                                <div class="col-span-2 border-t pt-6">
                                    <p class="text-[11px] font-bold text-gray-500 uppercase tracking-widest mb-4 border-b pb-2">Munkakör / Szerepkörök</p>
                                    <p class="text-xs text-gray-400 mb-3">Több szerepkör is választható egyszerre.</p>
                                    <div class="grid grid-cols-2 gap-3">
                                        @foreach($availableRoles as $role)
                                            <label class="flex items-center gap-3 p-3 border rounded-lg cursor-pointer hover:bg-green-50 transition
                                                {{ in_array($role->name, $selectedRoles) ? 'border-green-500 bg-green-50' : 'border-gray-200' }}">
                                                <input type="checkbox"
                                                    wire:model="selectedRoles"
                                                    value="{{ $role->name }}"
                                                    class="w-4 h-4 rounded border-gray-300 text-green-600 focus:ring-green-500">
                                                <div class="text-sm font-bold text-gray-800">{{ match($role->name) {
                                                    'hr-manager'   => 'HR vezető',
                                                    'logistics'    => 'Logisztikus',
                                                    'dispatcher'   => 'Diszpécser',
                                                    'worker'       => 'Mezőgazdasági dolgozó',
                                                    default        => $role->name
                                                } }}</div>
                                            </label>
                                        @endforeach
                                    </div>
                                    <x-input-error for="selectedRoles" class="mt-2 font-bold italic" />
                                </div>

                                <div class="col-span-2 flex justify-end gap-3 pt-6 border-t">
                                    <button type="button" wire:click="cancel()" class="px-6 py-2 border rounded-lg text-gray-600 hover:bg-gray-50">Mégse</button>
                                    <button type="submit" class="px-8 py-2 bg-green-700 text-white font-bold rounded-lg hover:bg-green-800 shadow-lg">Mentés</button>
                                </div>
                            </form>
                        </div>

                    </div>
                </div>
            @endif

                @if($currentPage == 'worker-list')
                    <div class="w-full animate-in fade-in duration-500">
                        <div class="flex justify-between items-end mb-6 border-b-4 border-gray-800 pb-2">
                            <h2 class="text-4xl font-black text-gray-800 italic uppercase">Munkavállalók</h2>
                        </div>

                        <div class="flex items-center gap-4 mb-6 flex-wrap">
                            <div class="flex-1 min-w-48">
                                <x-input wire:model.live.debounce.300ms="search"
                                    placeholder="Keresés névre, emailre, telefonszámra"
                                    class="w-full text-sm" />
                            </div>
                        </div>

                        <div class="bg-white rounded-xl overflow-x-auto shadow-2xl border border-gray-100">
                            <table class="w-full text-left border-collapse">
                                <thead class="bg-slate-900 text-white uppercase text-[11px] tracking-wider">
                                    <tr>
                                        <th class="px-6 py-4 w-16"></th>
                                        <th class="px-6 py-4">Munkavállaló</th>
                                        <th class="px-6 py-4">Elérhetőség</th>
                                        <th class="px-6 py-4 text-center">Munkakör</th>
                                        <th class="px-6 py-4"></th>
                                        <th class="px-6 py-4"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @forelse($workers as $worker)
                                        <tr class="hover:bg-green-50/50 transition duration-150"></tr>
                                        <td class="px-4 py-5">
                                            <div class="relative w-16 h-16 flex-shrink-0"
                                                x-data="{ show: false, timer: null }"
                                                @mouseenter="timer = setTimeout(() => show = true, 1000)"
                                                @mouseleave="clearTimeout(timer); show = false">

                                                <div class="w-16 h-16 overflow-hidden border border-gray-200 bg-gray-100 cursor-pointer">
                                                    @if($worker->profile_photo_path)
                                                        <img src="{{ Storage::url($worker->profile_photo_path) }}"
                                                            class="w-full h-full object-cover"
                                                            alt="{{ $worker->name }}">
                                                    @else
                                                        <div class="w-full h-full flex items-center justify-center bg-gray-200">
                                                            <span class="text-gray-500 font-black text-lg">
                                                                {{ strtoupper(collect(explode(' ', $worker->name))->filter()->take(2)->map(fn($n) => substr($n, 0, 1))->join('')) }}
                                                            </span>
                                                        </div>
                                                    @endif
                                                </div>

                                                <div x-show="show"
                                                    x-transition:enter="transition ease-out duration-150"
                                                    x-transition:enter-start="opacity-0 scale-95"
                                                    x-transition:enter-end="opacity-100 scale-100"
                                                    class="absolute left-20 top-0 z-50 w-36 h-36 rounded-xl overflow-hidden border-2 border-white shadow-2xl"
                                                    style="display: none;">
                                                    @if($worker->profile_photo_path)
                                                        <img src="{{ Storage::url($worker->profile_photo_path) }}"
                                                            class="w-full h-full object-cover">
                                                    @else
                                                        <div class="w-full h-full flex items-center justify-center bg-gray-200">
                                                            <span class="text-gray-500 font-black text-4xl">
                                                                {{ strtoupper(collect(explode(' ', $worker->name))->filter()->take(2)->map(fn($n) => substr($n, 0, 1))->join('')) }}
                                                            </span>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                            <td class="px-6 py-5">
                                                <div class="font-black text-gray-900 text-lg leading-none">{{ $worker->name }}</div>
                                            </td>
                                            <td class="px-6 py-5">
                                                <div class="text-sm text-gray-700">{{ $worker->phone ?? '—' }}</div>
                                                <div class="text-xs text-gray-400">{{$worker->email}}</div>
                                            </td>
                                            <td class="px-6 py-5 text-center">
                                                <div class="flex flex-wrap gap-1 mt-1">
                                                    @foreach($worker->roles as $role)
                                                        <span class="text-[9px] font-black uppercase px-2 py-0.5 rounded bg-slate-100 text-slate-600">
                                                            {{ match($role->name) {
                                                                'hr-manager'  => 'HR',
                                                                'logistics'   => 'Logisztikus',
                                                                'dispatcher'  => 'Diszpécser',
                                                                'worker'      => 'Mezőgazdasági dolgozó',
                                                                default       => $role->name
                                                            } }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            </td>
                                            @can('manage_workers')
                                            <td class="px-6 py-5 text-center">
                                                <button wire:click="resetPassword({{ $worker->id }})"
                                                    class="text-xs text-gray-400 hover:text-amber-600 transition font-bold">
                                                    Visszaállít
                                                </button>
                                                @if(session('reset_password_' . $worker->id))
                                                    <div class="mt-1 font-mono text-xs font-black text-amber-700 bg-amber-50 px-2 py-1 rounded">
                                                        {{ session('reset_password_' . $worker->id) }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="px-6 py-5 text-right text-gray-300 hover:text-green-600 cursor-pointer"
                                                wire:click="editWorker({{ $worker->id }})">
                                                <svg class="w-6 h-6 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                </svg>
                                            </td>
                                            @else
                                            <td colspan="2"></td>
                                            @endcan
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="px-6 py-20 text-center text-gray-400 italic">
                                                {{ $search ? 'Nincs találat a keresési feltételre.' : 'Nincs rögzített munkavállaló.' }}
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                @if($currentPage == 'license-create')
                    <div class="max-w-2xl mx-auto shadow-sm border border-gray-100 p-8 rounded-2xl">
                        <h2 class="text-3xl font-black mb-8 italic uppercase text-green-700">
                            {{ $editingLicId ? 'Jogosítvány módosítása' : 'Jogosítvány rögzítése' }}
                        </h2>

                        <form wire:submit.prevent="saveLicense" class="grid grid-cols-2 gap-8">
                            <div class="col-span-2">
                                <x-label value="Munkavállaló" />
                                <select wire:model="lic_user_id" class="w-full mt-1 border-gray-300 rounded-md shadow-sm">
                                    <option value="">— Válasszon munkavállalót —</option>
                                    @foreach($allWorkers as $worker)
                                        <option value="{{ $worker->id }}">{{ $worker->name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error for="lic_user_id" class="mt-1 font-bold italic" />
                            </div>

                            <div class="col-span-2">
                                <x-label value="Jogosítvány / Engedély típusa" />
                                <select wire:model="lic_license_type_id" class="w-full mt-1 border-gray-300 rounded-md shadow-sm">
                                    <option value="">— Válasszon típust —</option>
                                    @foreach($licenseTypes as $type)
                                        <option value="{{ $type->id }}">{{ $type->name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error for="lic_license_type_id" class="mt-1 font-bold italic" />
                            </div>

                            <div class="col-span-2">
                                <x-label value="Okmányszám" />
                                <x-input wire:model="lic_license_number" class="w-full mt-1 font-mono" placeholder="XX-123456" />
                                <x-input-error for="lic_license_number" class="mt-1 font-bold italic" />
                            </div>

                            <div>
                                <x-label value="Kiállítás dátuma" />
                                <x-input type="date" wire:model="lic_issued_at" class="w-full mt-1" />
                                <x-input-error for="lic_issued_at" class="mt-1 font-bold italic" />
                            </div>

                            <div>
                                <x-label value="Lejárat dátuma" />
                                <x-input type="date" wire:model="lic_expires_at" class="w-full mt-1" />
                                <x-input-error for="lic_expires_at" class="mt-1 font-bold italic" />
                            </div>

                            <div class="col-span-2 flex justify-end gap-3 pt-6 border-t">
                                <button type="button" wire:click="cancel()" class="px-6 py-2 border rounded-lg text-gray-600 hover:bg-gray-50">Mégse</button>
                                <button type="submit" class="px-8 py-2 bg-green-700 text-white font-bold rounded-lg hover:bg-green-800 shadow-lg">Mentés</button>
                            </div>
                        </form>
                    </div>
                @endif

                @if($currentPage == 'license-list')
                    <div class="w-full animate-in fade-in duration-500">
                        <div class="flex justify-between items-end mb-6 border-b-4 border-gray-800 pb-2">
                            <h2 class="text-4xl font-black text-gray-800 italic uppercase">Jogosítványok</h2>
                        </div>

                        <div class="flex items-center gap-3 mb-4">
                            <label class="text-[10px] font-bold text-gray-500 uppercase tracking-widest italic">Szűrés munkavállalóra:</label>
                            <select wire:model.live="lic_user_id" class="text-sm border-gray-300 rounded-lg shadow-sm focus:border-green-500 bg-gray-50">
                                <option value="">Összes munkavállaló</option>
                                @foreach($allWorkers as $worker)
                                    <option value="{{ $worker->id }}">{{ $worker->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="bg-white rounded-xl overflow-hidden shadow-2xl border border-gray-100">
                            <table class="w-full text-left border-collapse">
                                <thead class="bg-slate-900 text-white uppercase text-[11px] tracking-widest">
                                    <tr>
                                        <th class="px-6 py-4">Munkavállaló</th>
                                        <th class="px-6 py-4">Jogosítvány típusa</th>
                                        <th class="px-6 py-4">Okmányszám</th>
                                        <th class="px-6 py-4 text-center">Kiállítva</th>
                                        <th class="px-6 py-4 text-center">Lejárat</th>
                                        <th class="px-6 py-4 text-center">Állapot</th>
                                        <th class="px-6 py-4"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @forelse($licenses as $lic)
                                        @php
                                            $isExpired = $lic->expires_at && \Carbon\Carbon::parse($lic->expires_at)->isPast();
                                            $expiresSoon = $lic->expires_at && \Carbon\Carbon::parse($lic->expires_at)->isBefore(now()->addDays(30)) && !$isExpired;
                                        @endphp
                                        <tr class="hover:bg-green-50/50 transition duration-150">
                                            <td class="px-6 py-5">
                                                <div class="font-black text-gray-900">{{ $lic->user->name }}</div>
                                            </td>
                                            <td class="px-6 py-5">
                                                <div class="font-bold text-gray-800">{{ $lic->licenseType->name }}</div>
                                            </td>
                                            <td class="px-6 py-5 font-mono text-sm text-gray-700">
                                                {{ $lic->license_number }}
                                            </td>
                                            <td class="px-6 py-5 text-center text-sm text-gray-600">
                                                {{ $lic->issued_at ?? '—' }}
                                            </td>
                                            <td class="px-6 py-5 text-center text-sm text-gray-600">
                                                {{ $lic->expires_at ?? '—' }}
                                            </td>
                                            <td class="px-6 py-5 text-center">
                                                @if($isExpired)
                                                    <span class="inline-block px-3 py-1 rounded-full text-[10px] font-black uppercase bg-red-100 text-red-700">Lejárt</span>
                                                @elseif($expiresSoon)
                                                    <span class="inline-block px-3 py-1 rounded-full text-[10px] font-black uppercase bg-amber-100 text-amber-700">Hamarosan lejár</span>
                                                @else
                                                    <span class="inline-block px-3 py-1 rounded-full text-[10px] font-black uppercase bg-green-100 text-green-700">Érvényes</span>
                                                @endif
                                            </td>
                                            <td class="px-6 py-5 text-right text-gray-300 hover:text-green-600 cursor-pointer"
                                                wire:click="editLicense({{ $lic->id }})">
                                                <svg class="w-6 h-6 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                </svg>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="px-6 py-20 text-center text-gray-400 italic">Nincs rögzített jogosítvány.</td>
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