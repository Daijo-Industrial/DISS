<div class="w-full max-w-6xl mx-auto space-y-5">
    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-1.5 text-xs text-slate-500">
        <a href="{{ route('admin.users.index') }}" class="hover:text-slate-900 transition-colors">Users</a>
        <i class="bi bi-chevron-right text-[10px] text-slate-400"></i>
        <span class="text-slate-900 font-medium">Create New User</span>
    </nav>

    {{-- Page Header --}}
    <x-console.page-header title="Create New User">
        <x-slot:actions>
            <a href="{{ route('admin.users.index') }}"
                class="inline-flex items-center gap-1.5 h-8 px-3 rounded-md text-xs font-medium bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 transition-colors">
                <i class="bi bi-arrow-left text-xs"></i>
                Back to Users
            </a>
        </x-slot:actions>
    </x-console.page-header>

    <form wire:submit.prevent="save" class="space-y-5">
        {{-- Profile & Corporate Linkage Card --}}
        <x-console.card title="Profile & Corporate Linkage">
            <div class="space-y-4">
                {{-- Employee Search --}}
                <div class="space-y-1.5">
                    <label for="employeeSearch" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        Linked Employee Record <span class="font-normal normal-case tracking-normal text-slate-400">(Optional)</span>
                    </label>
                    <div class="relative">
                        <i class="bi bi-search text-xs text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input type="text" wire:model.live.debounce.300ms="employeeSearch" id="employeeSearch"
                            autofocus
                            class="flex h-8 w-full rounded-md border border-slate-200 bg-white pl-8 pr-3 text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-colors"
                            placeholder="Type NIK or employee name to search..." autocomplete="off">

                        @if (!empty($employeeOptions))
                            <div class="absolute z-50 mt-1 max-h-56 w-full overflow-auto rounded-md border border-slate-200 bg-white shadow-lg py-1">
                                @foreach ($employeeOptions as $emp)
                                    <button type="button"
                                        class="w-full px-3 py-2 text-left transition-colors hover:bg-slate-50 border-b border-slate-100 last:border-0"
                                        wire:click="selectEmployee({{ $emp['id'] }})">
                                        <div class="font-medium text-xs text-slate-900">{{ $emp['name'] }}</div>
                                        <div class="text-[11px] text-slate-500 flex items-center gap-1.5 mt-0.5">
                                            <span class="font-mono bg-slate-100 border border-slate-200 px-1 py-0.5 rounded text-[10px] text-slate-700">{{ $emp['nik'] }}</span>
                                            <span>·</span><span>{{ $emp['branch'] }}</span>
                                            <span>·</span><span>{{ $emp['dept_code'] }}</span>
                                        </div>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    @if ($selectedEmployeeLabel)
                        <div class="flex items-center justify-between gap-2 rounded-md bg-emerald-50 px-3 py-2 text-xs text-emerald-800 border border-emerald-200">
                            <div class="flex items-center gap-2 min-w-0">
                                <i class="bi bi-check-circle-fill text-emerald-600 text-xs shrink-0"></i>
                                <span class="truncate"><strong class="font-semibold">Linked:</strong> {{ $selectedEmployeeLabel }}</span>
                            </div>
                            <button type="button" wire:click="clearEmployee" class="text-[11px] font-medium text-rose-600 hover:text-rose-800 underline shrink-0 transition-colors">
                                Unlink
                            </button>
                        </div>
                    @endif
                    @error('employeeId')
                        <p class="text-[11px] text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Name + Email --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-1">
                    <div class="space-y-1">
                        <label for="name" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            Full Name <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" wire:model.defer="name" id="name"
                            class="flex h-8 w-full rounded-md border border-slate-200 bg-white px-3 text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-colors"
                            placeholder="e.g. Budi Santoso">
                        @error('name')<p class="text-[11px] text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="space-y-1">
                        <label for="email" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            Email Address <span class="text-rose-500">*</span>
                        </label>
                        <input type="email" wire:model.defer="email" id="email"
                            class="flex h-8 w-full rounded-md border border-slate-200 bg-white px-3 text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-colors"
                            placeholder="name@company.com">
                        @error('email')<p class="text-[11px] text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                {{-- Password --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <label for="password" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            Password <span class="text-rose-500">*</span>
                        </label>
                        <input type="password" wire:model.defer="password" id="password"
                            class="flex h-8 w-full rounded-md border border-slate-200 bg-white px-3 text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-colors"
                            placeholder="Minimum 8 characters">
                        @error('password')<p class="text-[11px] text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="space-y-1">
                        <label for="password_confirmation" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            Confirm Password <span class="text-rose-500">*</span>
                        </label>
                        <input type="password" wire:model.defer="password_confirmation" id="password_confirmation"
                            class="flex h-8 w-full rounded-md border border-slate-200 bg-white px-3 text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-colors"
                            placeholder="Repeat password">
                    </div>
                </div>

                {{-- Active Status Toggle --}}
                <div class="pt-3 border-t border-slate-200 flex items-center justify-between gap-4">
                    <div>
                        <div class="text-xs font-semibold text-slate-900">Account Access Status</div>
                        <div class="text-[11px] text-slate-500">Allow this user to log in immediately after creation.</div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer select-none">
                        <input type="checkbox" wire:model.defer="active" class="sr-only peer">
                        <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-indigo-600"></div>
                    </label>
                </div>
            </div>
        </x-console.card>

        {{-- Role Assignment Card --}}
        <x-console.card title="Role-Based Access Control">
            <x-admin.role-picker
                :roles="$this->roleCatalog"
                :modules="$this->moduleFilterOptions"
                model="selectedRoles"
            />
        </x-console.card>

        {{-- Form Actions --}}
        <div class="flex items-center justify-end gap-2 pb-2">
            <a href="{{ route('admin.users.index') }}"
                class="inline-flex items-center h-8 px-3 rounded-md border border-slate-200 bg-white text-slate-700 text-xs font-medium hover:bg-slate-50 transition-colors">
                Cancel
            </a>
            <button type="submit" wire:loading.attr="disabled" wire:target="save"
                class="inline-flex items-center gap-1.5 h-8 rounded-md bg-indigo-600 px-3.5 text-xs font-medium text-white hover:bg-indigo-700 transition-colors disabled:opacity-50">
                <i class="bi bi-arrow-repeat animate-spin text-xs" wire:loading wire:target="save"></i>
                <span wire:loading.remove wire:target="save">Create User</span>
                <span wire:loading wire:target="save">Saving...</span>
            </button>
        </div>
    </form>
</div>
