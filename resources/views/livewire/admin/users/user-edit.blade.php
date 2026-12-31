<div class="w-full max-w-6xl mx-auto space-y-5">
    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-1.5 text-xs text-slate-500">
        <a href="{{ route('admin.users.index') }}" class="hover:text-slate-900 transition-colors">Users</a>
        <i class="bi bi-chevron-right text-[10px] text-slate-400"></i>
        <span class="text-slate-900 font-medium truncate">{{ $name }}</span>
    </nav>

    {{-- User Header Card --}}
    <div class="bg-white p-4 rounded-lg border border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-start sm:items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-slate-200 text-slate-700 flex items-center justify-center font-semibold text-sm shrink-0 select-none">
                {{ strtoupper(substr($name ?: 'U', 0, 1)) }}
            </div>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-1.5">
                    <h1 class="text-lg font-semibold text-slate-900 tracking-tight">{{ $name }}</h1>
                    @if (!$emailVerifiedAt)
                        <x-console.status-badge tone="warning" :dot="false">Unverified</x-console.status-badge>
                    @endif
                    @if ($active)
                        <x-console.status-badge tone="success">Active</x-console.status-badge>
                    @else
                        <x-console.status-badge tone="neutral">Suspended</x-console.status-badge>
                    @endif
                    @if ($isDormant)
                        <x-console.status-badge tone="warning">Dormant &gt;30d</x-console.status-badge>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-slate-500 mt-0.5">
                    <span class="font-mono text-slate-600">{{ $email }}</span>
                    @if ($selectedEmployeeLabel)
                        <span class="text-slate-300">·</span>
                        <span class="text-indigo-700 font-medium">{{ $selectedEmployeeLabel }}</span>
                    @endif
                    @if ($createdAt)
                        <span class="text-slate-300">·</span>
                        <span class="text-slate-400">Joined {{ $createdAt->format('M d, Y') }}</span>
                    @endif
                </div>
            </div>
        </div>

        <a href="{{ route('admin.users.index') }}"
            class="inline-flex items-center gap-1.5 h-8 px-3 rounded-md text-xs font-medium bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 transition-colors self-start md:self-center shrink-0">
            <i class="bi bi-arrow-left text-xs"></i>
            Back to Users
        </a>
    </div>

    {{-- Status Flash Alert --}}
    @if (session('status') || session('success'))
        <div class="px-3.5 py-2.5 rounded-md bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <i class="bi bi-check-circle-fill text-emerald-600 text-xs shrink-0"></i>
                <span>{{ session('status') ?? session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900">
                <i class="bi bi-x text-sm leading-none"></i>
            </button>
        </div>
    @endif

    {{-- Segmented Tab Navigation --}}
    <div class="inline-flex items-center gap-1 p-1 bg-slate-100 rounded-lg border border-slate-200 overflow-x-auto max-w-full">
        <button type="button" wire:click="setTab('profile')"
            class="inline-flex items-center gap-1.5 h-7 px-3 rounded-md text-xs font-medium transition-colors whitespace-nowrap {{ $tab === 'profile' ? 'bg-white text-slate-900 border border-slate-200/80' : 'text-slate-600 hover:text-slate-900 border border-transparent' }}">
            <i class="bi bi-person text-xs"></i>
            <span>Profile & HR</span>
        </button>

        <button type="button" wire:click="setTab('roles')"
            class="inline-flex items-center gap-1.5 h-7 px-3 rounded-md text-xs font-medium transition-colors whitespace-nowrap {{ $tab === 'roles' ? 'bg-white text-slate-900 border border-slate-200/80' : 'text-slate-600 hover:text-slate-900 border border-transparent' }}">
            <i class="bi bi-shield-check text-xs"></i>
            <span>Roles & Access</span>
            <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold tabular-nums {{ $tab === 'roles' ? 'bg-slate-100 text-slate-800' : 'bg-slate-200/80 text-slate-600' }}">
                {{ count($selectedRoles) }}
            </span>
        </button>

        <button type="button" wire:click="setTab('activity')"
            class="inline-flex items-center gap-1.5 h-7 px-3 rounded-md text-xs font-medium transition-colors whitespace-nowrap {{ $tab === 'activity' ? 'bg-white text-slate-900 border border-slate-200/80' : 'text-slate-600 hover:text-slate-900 border border-transparent' }}">
            <i class="bi bi-activity text-xs"></i>
            <span>Activity & Usage</span>
            @if ($isDormant)
                <span class="w-1.5 h-1.5 rounded-full bg-amber-500" title="Account dormant (>30d)"></span>
            @endif
        </button>

        <button type="button" wire:click="setTab('security')"
            class="inline-flex items-center gap-1.5 h-7 px-3 rounded-md text-xs font-medium transition-colors whitespace-nowrap {{ $tab === 'security' ? 'bg-white text-slate-900 border border-slate-200/80' : 'text-slate-600 hover:text-slate-900 border border-transparent' }}">
            <i class="bi bi-lock text-xs"></i>
            <span>Security</span>
        </button>
    </div>

    {{-- TAB 1: Profile & HR Linkage --}}
    @if ($tab === 'profile')
        <form wire:submit.prevent="saveProfile">
            <x-console.card title="Profile & Corporate Linkage">
                <div class="space-y-4">
                    {{-- Employee Search & Link --}}
                    <div class="space-y-1.5">
                        <label for="employeeSearch" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            Linked Employee Record <span class="font-normal normal-case tracking-normal text-slate-400">(Optional)</span>
                        </label>
                        <div class="relative">
                            <i class="bi bi-search text-xs text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                            <input type="text" wire:model.live.debounce.300ms="employeeSearch" id="employeeSearch"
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

                    {{-- Full Name + Email --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-1">
                        <div class="space-y-1">
                            <label for="name" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                Full Name <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" wire:model.defer="name" id="name"
                                class="flex h-8 w-full rounded-md border border-slate-200 bg-white px-3 text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-colors">
                            @error('name')<p class="text-[11px] text-rose-600">{{ $message }}</p>@enderror
                        </div>

                        <div class="space-y-1">
                            <label for="email" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                Email Address <span class="text-rose-500">*</span>
                            </label>
                            <input type="email" wire:model.defer="email" id="email"
                                class="flex h-8 w-full rounded-md border border-slate-200 bg-white px-3 text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-colors">
                            @error('email')<p class="text-[11px] text-rose-600">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    {{-- Active Status Toggle --}}
                    <div class="pt-3 border-t border-slate-200 flex items-center justify-between gap-4">
                        <div>
                            <div class="text-xs font-semibold text-slate-900">Account Access Status</div>
                            <div class="text-[11px] text-slate-500">Enable or disable this user's ability to log in and access DISS.</div>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer select-none">
                            <input type="checkbox" wire:model.defer="active" class="sr-only peer">
                            <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-indigo-600"></div>
                        </label>
                    </div>

                    {{-- Actions --}}
                    <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-3">
                        <a href="{{ route('admin.users.index') }}"
                            class="inline-flex items-center h-8 px-3 rounded-md border border-slate-200 bg-white text-slate-700 text-xs font-medium hover:bg-slate-50 transition-colors">
                            Cancel
                        </a>
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveProfile"
                            class="inline-flex items-center gap-1.5 h-8 rounded-md bg-indigo-600 px-3.5 text-xs font-medium text-white hover:bg-indigo-700 transition-colors disabled:opacity-50">
                            <i class="bi bi-arrow-repeat animate-spin text-xs" wire:loading wire:target="saveProfile"></i>
                            <span wire:loading.remove wire:target="saveProfile">Save Profile</span>
                            <span wire:loading wire:target="saveProfile">Saving...</span>
                        </button>
                    </div>
                </div>
            </x-console.card>
        </form>
    @endif

    {{-- TAB 2: Roles & Access --}}
    @if ($tab === 'roles')
        <form wire:submit.prevent="saveRoles">
            <x-console.card title="Role-Based Access Control">
                <div class="space-y-4">
                    <x-admin.role-picker
                        :roles="$this->roleCatalog"
                        :modules="$this->moduleFilterOptions"
                        :original-roles="$originalRoles"
                        model="selectedRoles"
                    />

                    {{-- Legacy Direct Permissions Callout --}}
                    @if (count($originalDirectPermissions) > 0)
                        <div class="rounded-md border border-amber-200 bg-amber-50/70 p-3.5 space-y-2.5">
                            <div class="flex items-start gap-2.5">
                                <i class="bi bi-exclamation-triangle-fill text-amber-600 text-xs mt-0.5 shrink-0"></i>
                                <div>
                                    <h4 class="text-xs font-semibold text-amber-900">Legacy Direct Permissions Assigned</h4>
                                    <p class="text-[11px] text-amber-800 mt-0.5 leading-relaxed">
                                        This account has direct permission grants. To maintain clean RBAC standards, uncheck these permissions to revoke them. Direct permission additions are locked in favor of roles.
                                    </p>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2">
                                @foreach ($originalDirectPermissions as $perm)
                                    <label class="flex items-center gap-2 px-2.5 py-1.5 rounded-md bg-white border border-amber-200 hover:bg-amber-50/50 text-xs cursor-pointer transition-colors">
                                        <input type="checkbox" value="{{ $perm }}" wire:model.defer="selectedDirectPermissions" class="h-3.5 w-3.5 rounded border-amber-300 text-indigo-600 focus:ring-indigo-500">
                                        <span class="font-mono text-[11px] text-amber-950 truncate">{{ $perm }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Actions --}}
                    <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-3">
                        <a href="{{ route('admin.users.index') }}"
                            class="inline-flex items-center h-8 px-3 rounded-md border border-slate-200 bg-white text-slate-700 text-xs font-medium hover:bg-slate-50 transition-colors">
                            Cancel
                        </a>
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveRoles"
                            class="inline-flex items-center gap-1.5 h-8 rounded-md bg-indigo-600 px-3.5 text-xs font-medium text-white hover:bg-indigo-700 transition-colors disabled:opacity-50">
                            <i class="bi bi-arrow-repeat animate-spin text-xs" wire:loading wire:target="saveRoles"></i>
                            <span wire:loading.remove wire:target="saveRoles">Save Roles & Permissions</span>
                            <span wire:loading wire:target="saveRoles">Saving...</span>
                        </button>
                    </div>
                </div>
            </x-console.card>
        </form>
    @endif

    {{-- TAB 3: Activity & Usage --}}
    @if ($tab === 'activity')
        <x-console.card title="Navigation & Usage Profile">
            <x-slot:actions>
                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 text-slate-700 border border-slate-200 tabular-nums">
                    {{ $visitStats['total_visits'] }} Total Page Visits
                </span>
            </x-slot:actions>

            <div class="space-y-4">
                {{-- Dormancy Alert Banner --}}
                @if ($isDormant)
                    <div class="p-3 rounded-md bg-amber-50 border border-amber-200 text-amber-900 text-xs flex items-start gap-2.5">
                        <i class="bi bi-exclamation-triangle-fill text-amber-600 text-xs mt-0.5 shrink-0"></i>
                        <div>
                            <div class="font-semibold text-amber-950">Inactive Account Alert (&gt;30 Days)</div>
                            <div class="mt-0.5 text-[11px] text-amber-800 leading-relaxed">
                                This user is active but has not accessed any recorded system routes in the last 30 days. Consider verifying whether access is still required or deactivating the account.
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Activity Metrics --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="bg-slate-50/70 p-3 rounded-md border border-slate-200">
                        <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Last Active</div>
                        <div class="text-sm font-semibold text-slate-900 mt-0.5">
                            {{ $visitStats['last_visited_at'] ? \Illuminate\Support\Carbon::parse($visitStats['last_visited_at'])->diffForHumans() : 'Never' }}
                        </div>
                        <div class="text-[11px] text-slate-400 mt-0.5 tabular-nums">
                            {{ $visitStats['last_visited_at'] ? \Illuminate\Support\Carbon::parse($visitStats['last_visited_at'])->format('M d, Y H:i') : 'No recorded visits' }}
                        </div>
                    </div>
                    <div class="bg-slate-50/70 p-3 rounded-md border border-slate-200">
                        <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Total Visits</div>
                        <div class="text-sm font-semibold text-slate-900 mt-0.5 tabular-nums">{{ $visitStats['total_visits'] }} hits</div>
                        <div class="text-[11px] text-slate-400 mt-0.5">Across all named routes</div>
                    </div>
                    <div class="bg-slate-50/70 p-3 rounded-md border border-slate-200">
                        <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Distinct Modules Visited</div>
                        <div class="text-sm font-semibold text-slate-900 mt-0.5 tabular-nums">{{ $visitStats['distinct_routes'] }} features</div>
                        <div class="text-[11px] text-slate-400 mt-0.5">Unique section visits</div>
                    </div>
                </div>

                {{-- Top Visited Routes --}}
                <div>
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-2">Top Visited Routes</div>
                    @if (count($topVisitedPages) > 0)
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                            @foreach ($topVisitedPages as $visit)
                                <div class="px-3 py-2.5 rounded-md border border-slate-200 bg-slate-50/40 hover:bg-slate-50 flex items-center justify-between transition-colors">
                                    <div class="min-w-0 pr-3">
                                        <div class="text-xs font-medium text-slate-900 truncate">{{ $visit['module'] }}</div>
                                        <div class="text-[11px] text-slate-500 font-mono truncate">{{ $visit['route_name'] }}</div>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200 tabular-nums">
                                            {{ $visit['visit_count'] }}x
                                        </span>
                                        <div class="text-[10px] text-slate-400 mt-0.5">
                                            {{ \Illuminate\Support\Carbon::parse($visit['last_visited_at'])->diffForHumans() }}
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="p-6 text-center text-slate-400 text-xs bg-slate-50/50 rounded-md border border-dashed border-slate-200">
                            <i class="bi bi-activity text-xl text-slate-300 block mb-1"></i>
                            No recorded page visits yet.
                        </div>
                    @endif
                </div>
            </div>
        </x-console.card>
    @endif

    {{-- TAB 4: Security --}}
    @if ($tab === 'security')
        <div class="space-y-4">
            {{-- Password Reset Card --}}
            <form wire:submit.prevent="savePassword">
                <x-console.card title="Change Password">
                    <div class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-1">
                                <label for="password" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                    New Password <span class="text-rose-500">*</span>
                                </label>
                                <input type="password" wire:model.defer="password" id="password"
                                    class="flex h-8 w-full rounded-md border border-slate-200 bg-white px-3 text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-colors"
                                    placeholder="Minimum 8 characters">
                                @error('password')<p class="text-[11px] text-rose-600">{{ $message }}</p>@enderror
                            </div>

                            <div class="space-y-1">
                                <label for="password_confirmation" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                    Confirm New Password <span class="text-rose-500">*</span>
                                </label>
                                <input type="password" wire:model.defer="password_confirmation" id="password_confirmation"
                                    class="flex h-8 w-full rounded-md border border-slate-200 bg-white px-3 text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-colors"
                                    placeholder="Repeat new password">
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-3">
                            <button type="submit" wire:loading.attr="disabled" wire:target="savePassword"
                                class="inline-flex items-center gap-1.5 h-8 rounded-md bg-indigo-600 px-3.5 text-xs font-medium text-white hover:bg-indigo-700 transition-colors disabled:opacity-50">
                                <i class="bi bi-arrow-repeat animate-spin text-xs" wire:loading wire:target="savePassword"></i>
                                <span wire:loading.remove wire:target="savePassword">Update Password</span>
                                <span wire:loading wire:target="savePassword">Updating...</span>
                            </button>
                        </div>
                    </div>
                </x-console.card>
            </form>

            {{-- Email Verification Tool --}}
            <x-console.card title="Administrative Email Verification">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3 rounded-md border {{ $emailVerifiedAt ? 'bg-emerald-50 border-emerald-200' : 'bg-amber-50 border-amber-200' }}">
                    <div class="flex items-start sm:items-center gap-2.5">
                        @if ($emailVerifiedAt)
                            <i class="bi bi-check-circle-fill text-emerald-600 text-sm shrink-0"></i>
                            <div>
                                <div class="text-xs font-semibold text-emerald-900">Email Address Verified</div>
                                <div class="text-[11px] text-emerald-700 mt-0.5">
                                    Verified on {{ $emailVerifiedAt->format('F d, Y \a\t H:i:s') }}
                                </div>
                            </div>
                        @else
                            <i class="bi bi-exclamation-triangle-fill text-amber-600 text-sm shrink-0"></i>
                            <div>
                                <div class="text-xs font-semibold text-amber-900">Email Address Unverified</div>
                                <div class="text-[11px] text-amber-700 mt-0.5">
                                    User has not completed the email OTP verification step.
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="shrink-0">
                        @if ($emailVerifiedAt)
                            <button type="button" wire:click="toggleEmailVerification"
                                wire:confirm="Are you sure you want to mark this account's email as unverified?"
                                class="inline-flex items-center h-8 px-3 rounded-md border border-rose-200 bg-white text-rose-700 hover:bg-rose-50 text-xs font-medium transition-colors">
                                Mark as Unverified
                            </button>
                        @else
                            <button type="button" wire:click="toggleEmailVerification"
                                wire:confirm="Are you sure you want to administratively verify this account's email address?"
                                class="inline-flex items-center h-8 px-3 rounded-md bg-emerald-600 text-white hover:bg-emerald-700 text-xs font-medium transition-colors">
                                Mark as Verified
                            </button>
                        @endif
                    </div>
                </div>
            </x-console.card>
        </div>
    @endif
</div>
