<div class="w-full max-w-6xl mx-auto space-y-6">
    {{-- Breadcrumb Navigation --}}
    <nav class="flex items-center gap-2 text-xs font-medium text-slate-400">
        <a href="{{ route('admin.users.index') }}" class="hover:text-slate-700 transition-colors">Users</a>
        <svg class="w-3.5 h-3.5 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 5 7 7-7 7" />
        </svg>
        <span class="text-slate-800 font-semibold">Create New User</span>
    </nav>

    {{-- Header Card --}}
    <div class="bg-white p-4 rounded-xl border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-lg font-semibold text-slate-900 tracking-tight">Create New User</h1>
            <p class="text-xs text-slate-500 mt-0.5">Set up login credentials, optional employee linkage, and role-based access.</p>
        </div>
        <a href="{{ route('admin.users.index') }}"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 transition-colors shadow-2xs self-start sm:self-auto">
            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Users
        </a>
    </div>

    <form wire:submit.prevent="save" class="space-y-6">
        {{-- Account Details Card --}}
        <div class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200/80 shadow-xs space-y-6">
            <div class="border-b border-slate-100 pb-4">
                <h3 class="text-base font-bold text-slate-900 tracking-tight">Profile & Corporate Linkage</h3>
                <p class="text-xs text-slate-500 mt-0.5">Optionally link an employee record (NIK) for HR/ticketing features, then enter account details.</p>
            </div>

            {{-- Employee Search --}}
            <div class="space-y-2">
                <label for="employeeSearch" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                    Linked Employee Record <span class="text-slate-400 font-normal normal-case tracking-normal">(Optional)</span>
                </label>
                <div class="relative">
                    <input type="text" wire:model.live.debounce.300ms="employeeSearch" id="employeeSearch"
                        autofocus
                        class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors"
                        placeholder="Type NIK or employee name to search..." autocomplete="off">

                    @if (!empty($employeeOptions))
                        <div class="absolute z-50 mt-1.5 max-h-56 w-full overflow-auto rounded-xl border border-slate-200 bg-white shadow-xl py-1">
                            @foreach ($employeeOptions as $emp)
                                <button type="button"
                                    class="w-full px-4 py-2.5 text-left transition-colors hover:bg-slate-50 border-b border-slate-100 last:border-0"
                                    wire:click="selectEmployee({{ $emp['id'] }})">
                                    <div class="font-semibold text-sm text-slate-900">{{ $emp['name'] }}</div>
                                    <div class="text-xs text-slate-500 flex items-center gap-2 mt-0.5">
                                        <span class="font-mono bg-slate-100 px-1.5 py-0.5 rounded text-[11px] font-semibold text-slate-700">{{ $emp['nik'] }}</span>
                                        <span>•</span><span>{{ $emp['branch'] }}</span>
                                        <span>•</span><span>{{ $emp['dept_code'] }}</span>
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if ($selectedEmployeeLabel)
                    <div class="mt-2.5 flex items-center justify-between gap-3 rounded-xl bg-emerald-50/80 px-3.5 py-2.5 text-xs font-medium text-emerald-800 border border-emerald-200/70">
                        <div class="flex items-center gap-2">
                            <svg class="h-4 w-4 text-emerald-600 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                            </svg>
                            <span><strong>Linked:</strong> {{ $selectedEmployeeLabel }}</span>
                        </div>
                        <button type="button" wire:click="clearEmployee" class="text-xs text-rose-600 hover:text-rose-800 font-semibold underline transition-colors">
                            Unlink
                        </button>
                    </div>
                @endif
                @error('employeeId')
                    <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Name + Email --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-2">
                <div>
                    <label for="name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Full Name <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" wire:model.defer="name" id="name"
                        class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors"
                        placeholder="e.g. Budi Santoso">
                    @error('name')<p class="text-xs text-rose-500 mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Email Address <span class="text-rose-500">*</span>
                    </label>
                    <input type="email" wire:model.defer="email" id="email"
                        class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors"
                        placeholder="name@company.com">
                    @error('email')<p class="text-xs text-rose-500 mt-1">{{ $message }}</p>@enderror
                </div>
            </div>

            {{-- Password --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Password <span class="text-rose-500">*</span>
                    </label>
                    <input type="password" wire:model.defer="password" id="password"
                        class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors"
                        placeholder="Minimum 8 characters">
                    @error('password')<p class="text-xs text-rose-500 mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Confirm Password <span class="text-rose-500">*</span>
                    </label>
                    <input type="password" wire:model.defer="password_confirmation" id="password_confirmation"
                        class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors"
                        placeholder="Repeat password">
                </div>
            </div>

            {{-- Active Status Toggle --}}
            <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                <div>
                    <div class="text-sm font-semibold text-slate-900">Account Access Status</div>
                    <div class="text-xs text-slate-500">Allow this user to log in immediately after creation.</div>
                </div>
                <label class="relative inline-flex items-center cursor-pointer select-none">
                    <input type="checkbox" wire:model.defer="active" class="sr-only peer">
                    <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-slate-900"></div>
                </label>
            </div>
        </div>

        {{-- Role Assignment Card --}}
        <div class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200/80 shadow-xs space-y-6">
            <div class="border-b border-slate-100 pb-4">
                <h3 class="text-base font-bold text-slate-900 tracking-tight">Role-Based Access Control</h3>
                <p class="text-xs text-slate-500 mt-0.5">Each role is shown once with every module it affects. Selecting a role grants its permissions across all listed modules.</p>
            </div>

            <x-admin.role-picker
                :roles="$this->roleCatalog"
                :modules="$this->moduleFilterOptions"
                model="selectedRoles"
            />
        </div>

        {{-- Form Actions --}}
        <div class="flex items-center justify-end gap-3 pb-4">
            <a href="{{ route('admin.users.index') }}" class="px-4 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50 transition-colors">
                Cancel
            </a>
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-5 py-2 text-xs font-semibold text-white hover:bg-black transition-colors disabled:opacity-50 shadow-xs">
                <x-bx-loader-alt class="w-3.5 h-3.5 animate-spin" wire:loading wire:target="save" />
                <span wire:loading.remove wire:target="save">Create User</span>
                <span wire:loading wire:target="save">Saving...</span>
            </button>
        </div>
    </form>
</div>
