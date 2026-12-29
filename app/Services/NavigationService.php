<?php

namespace App\Services;

use App\Models\UserPageVisit;
use App\Models\UserPinnedRoute;
use Illuminate\Support\Facades\Auth;

class NavigationService
{
    /**
     * Get personalized navigation menu for the current user
     */
    public static function getPersonalizedMenu(): array
    {
        $user = Auth::user();

        if (! $user) {
            return self::getGuestMenu();
        }

        // Get base menu structure
        $menu = self::getBaseMenuStructure();

        // Apply role-based filtering
        $menu = self::applyRoleBasedFiltering($menu, $user);

        // Add Quick Access section
        $menu = self::addQuickAccessSection($menu, $user);

        // Apply smart defaults for collapsible sections
        $menu = self::applySmartDefaults($menu, $user);

        // Ensure all menu items have required keys
        $menu = self::ensureRequiredKeys($menu);

        return $menu;
    }

    /**
     * Get base menu structure (all possible items)
     */
    private static function getBaseMenuStructure(): array
    {
        return [
            // Quick Access will be inserted here

            // Core Navigation
            [
                'type' => 'single',
                'label' => 'Dashboard',
                'route' => 'home',
                'icon' => 'home',
                'active' => request()->routeIs('home'),
                'permission' => 'dashboard.view', // Available to all users with basic access
                'priority' => 100,
            ],

            // Section: Administration & Management
            ['type' => 'divider', 'label' => 'Management'],
            [
                'type' => 'group',
                'label' => 'Administration',
                'icon' => 'cog-6-tooth',
                // Removed group-level roles to allow partial access (if a user has any child permission, they'll see the group)
                'priority' => 90,
                'children' => [
                    [
                        'label' => 'System Settings',
                        'icon' => 'adjustments-horizontal',
                        'type' => 'group',
                        'active' => request()->routeIs('admin.access-overview.*') || request()->routeIs('admin.users.*') || request()->routeIs('admin.roles.*') || request()->routeIs('admin.permission-sync.*') || request()->routeIs('admin.approval-rules.*') || request()->routeIs('admin.departments.*') || request()->routeIs('admin.employees.*'),
                        'children' => [
                            [
                                'label' => 'Access Overview',
                                'route' => 'admin.access-overview.index',
                                'icon' => 'shield',
                                'active' => request()->routeIs('admin.access-overview.*'),
                                'permission' => ['system.admin', 'role.view-any'],
                            ],
                            [
                                'label' => 'Users',
                                'route' => 'admin.users.index',
                                'icon' => 'users',
                                'active' => request()->routeIs('admin.users.*'),
                                'permission' => 'user.view-any',
                            ],
                            [
                                'label' => 'Roles',
                                'route' => 'admin.roles.index',
                                'icon' => 'key',
                                'active' => request()->routeIs('admin.roles.*'),
                                'permission' => 'role.view-any',
                            ],
                            [
                                'label' => 'Permission Sync',
                                'route' => 'admin.permission-sync.index',
                                'icon' => 'arrow-path',
                                'active' => request()->routeIs('admin.permission-sync.*'),
                                'permission' => 'system.admin',
                            ],
                            [
                                'label' => 'Departments',
                                'route' => 'admin.departments.index',
                                'icon' => 'building-office-2',
                                'active' => request()->routeIs('admin.departments.*'),
                                'permission' => 'department.view-any',
                            ],
                            [
                                'label' => 'Employees',
                                'route' => 'admin.employees.index',
                                'icon' => 'user-group',
                                'active' => request()->routeIs('admin.employees.*'),
                                'permission' => 'employee.view-any',
                            ],
                            [
                                'label' => 'Approval Rules',
                                'route' => 'admin.approval-rules.index',
                                'icon' => 'check-badge',
                                'active' => request()->routeIs('admin.approval-rules.*'),
                                'permission' => 'approval.manage-rules',
                            ],
                        ],
                    ],
                    [
                        'label' => 'P&E Data (Weekly)',
                        'route' => 'admin.evaluation-data-weekly.index',
                        'icon' => 'table-cells',
                        'active' => request()->routeIs('admin.evaluation-data-weekly.*'),
                        'permission' => 'evaluation.view-any',
                    ],
                ],
            ],
            [
                'type' => 'group',
                'label' => 'IT Support',
                'icon' => 'lifebuoy',
                'priority' => 88,
                'children' => [
                    [
                        'label' => 'Support Tickets',
                        'route' => 'ticketing.list',
                        'icon' => 'ticket',
                        'active' => request()->routeIs('ticketing.list') || request()->routeIs('ticketing.show'),
                        'permission' => ['ticketing.view', 'dashboard.view'],
                    ],
                    [
                        'label' => 'Queue & Operations',
                        'route' => 'ticketing.dashboard',
                        'icon' => 'computer-desktop',
                        'active' => request()->routeIs('ticketing.dashboard'),
                        'permission' => ['ticketing.manage', 'system.admin'],
                    ],
                    [
                        'label' => 'KPI & SLA Analytics',
                        'route' => 'ticketing.admin.kpi',
                        'icon' => 'chart-bar',
                        'active' => request()->routeIs('ticketing.admin.kpi'),
                        'permission' => ['ticketing.admin', 'system.admin'],
                    ],
                ],
            ],

            // Section: Operations & Assets
            ['type' => 'divider', 'label' => 'Operations'],
            [
                'type' => 'single',
                'label' => 'IT Asset Console',
                'route' => 'assets.dashboard',
                'icon' => 'database',
                'active' => request()->routeIs('assets.*') || request()->routeIs('consumables.*') || request()->routeIs('locations.*'),
                'permission' => 'inventory.view',
                'priority' => 80,
            ],
            [
                'type' => 'group',
                'label' => 'Quality Control',
                'icon' => 'beaker',
                'permission' => 'qc.view',
                'priority' => 75,
                'children' => [
                    [
                        'label' => 'Verification Reports',
                        'route' => 'verification.index',
                        'icon' => 'clipboard-document-check',
                        'active' => request()->routeIs('verification.*'),
                        'permission' => 'qc.view',
                    ],
                    [
                        'label' => 'Form Adjust',
                        'route' => 'listformadjust',
                        'icon' => 'clipboard-document-list',
                        'active' => request()->routeIs('listformadjust'),
                        'permission' => 'qc.view',
                    ],
                    [
                        'label' => 'Defect Categories',
                        'route' => 'qaqc.defectcategory',
                        'icon' => 'x-circle',
                        'active' => request()->routeIs('qaqc.defectcategory'),
                        'permission' => 'qc.manage',
                    ],
                ],
            ],
            [
                'type' => 'group',
                'label' => 'Production',
                'icon' => 'cog',
                'permission' => 'production.view',
                'priority' => 70,
                'children' => [
                    [
                        'label' => 'Form Request Trial',
                        'route' => 'pe.formlist',
                        'icon' => 'clipboard-document-list',
                        'active' => request()->routeIs('pe.*'),
                        'permission' => 'production.view',
                    ],
                ],
            ],

            // Section: Business Operations
            ['type' => 'divider', 'label' => 'Business'],
            [
                'type' => 'group',
                'label' => 'Procurement',
                'icon' => 'shopping-cart',
                'permission' => 'pr.view-any',
                'priority' => 85,
                'children' => [
                    [
                        'label' => 'Purchase Requests',
                        'route' => 'purchase-requests.index',
                        'icon' => 'clipboard-document-list',
                        'active' => request()->routeIs('purchase-requests.index') && request('status') !== 'APPROVED',
                        'permission' => ['pr.view-all', 'pr.view'],
                    ],
                    [
                        'label' => 'Purchase Orders',
                        'route' => 'po.index',
                        'icon' => 'clipboard-document-check',
                        'active' => request()->routeIs('po.index'),
                        'permission' => 'po.view-any',
                    ],
                    [
                        'label' => 'Invoices',
                        'route' => 'invoices.index',
                        'icon' => 'receipt',
                        'active' => request()->routeIs('invoices.index'),
                        'permission' => 'po.view-any',
                    ],
                    [
                        'label' => 'Forecast Prediction',
                        'route' => 'purchasing_home',
                        'icon' => 'chart-bar',
                        'active' => request()->routeIs('purchasing_home'),
                        'permission' => 'purchasing.view',
                    ],
                    [
                        'label' => 'Supplier Evaluation',
                        'route' => 'purchasing.evaluationsupplier.index',
                        'icon' => 'check-circle',
                        'active' => request()->routeIs('purchasing.evaluationsupplier.*'),
                        'permission' => 'purchasing.view',
                    ],
                    [
                        'label' => 'Forecast Customer Master',
                        'route' => 'fc.index',
                        'icon' => 'user-group',
                        'active' => request()->routeIs('fc.index'),
                        'permission' => 'purchasing.forecast',
                    ],
                ],
            ],

            // Section: Finance & Oversight
            ['type' => 'divider', 'label' => 'Finance'],
            [
                'type' => 'group',
                'label' => 'Finance & Accounting',
                'icon' => 'currency-dollar',
                'permission' => 'budget.view',
                'priority' => 85,
                'children' => [
                    [
                        'label' => 'Approved PRs',
                        'route' => 'purchase-requests.index',
                        'params' => ['status' => 'APPROVED'],
                        'icon' => 'clipboard-document-check',
                        'active' => request()->routeIs('purchase-requests.index') && request('status') === 'APPROVED',
                        'permission' => 'pr.view-all',
                    ],
                    [
                        'label' => 'Monthly Budget Reports',
                        'route' => 'monthly-budget-reports.index',
                        'icon' => 'chart-bar',
                        'active' => request()->routeIs('monthly-budget-reports.*'),
                        'permission' => 'budget.view',
                    ],
                    [
                        'label' => 'Budget Summary Reports',
                        'route' => 'monthly-budget-summary.index',
                        'icon' => 'chart-bar',
                        'active' => request()->routeIs('monthly-budget-summary.*'),
                        'permission' => 'budget.view',
                    ],
                ],
            ],
            [
                'type' => 'group',
                'label' => 'Operations',
                'icon' => 'truck',
                'permission' => 'ops.view',
                'priority' => 80,
                'children' => [
                    [
                        'label' => 'Delivery Notes',
                        'route' => 'delivery-notes.index',
                        'icon' => 'clipboard-document-list',
                        'active' => request()->routeIs('delivery-notes.*'),
                        'permission' => 'ops.view',
                    ],
                    [
                        'label' => 'Destinations',
                        'route' => 'destination.index',
                        'icon' => 'map-pin',
                        'active' => request()->routeIs('destination.*'),
                        'permission' => 'ops.view',
                    ],
                    [
                        'label' => 'Fleet Operations',
                        'route' => 'vehicles.operations',
                        'icon' => 'broadcast',
                        'active' => request()->routeIs('vehicles.operations'),
                        'permission' => 'fleet.manage',
                    ],
                    [
                        'label' => 'Vehicles',
                        'route' => 'vehicles.index',
                        'icon' => 'truck',
                        'active' => (request()->routeIs('vehicles.*') && ! request()->routeIs('vehicles.operations')) || request()->routeIs('services.*'),
                        'permission' => ['fleet.view', 'fleet.manage', 'fleet.inspect', 'ops.view'],
                    ],
                    [
                        'label' => 'SPK Management',
                        'route' => 'spk.index',
                        'icon' => 'clipboard-document-check',
                        'active' => request()->routeIs('spk.*'),
                        'permission' => 'spk.view',
                    ],
                    [
                        'label' => 'Daily Reports',
                        'route' => 'daily-reports.index',
                        'icon' => 'clipboard-document-list',
                        'active' => request()->routeIs('daily-reports.*'),
                        'permission' => 'ops.view',
                    ],
                    [
                        'label' => 'Department Expenses',
                        'route' => 'department-expenses.index',
                        'icon' => 'currency-dollar',
                        'active' => request()->routeIs('department-expenses.*'),
                        'permission' => 'expense.view',
                    ],
                ],
            ],

            // Section: Human Resources
            ['type' => 'divider', 'label' => 'Human Resources'],
            [
                'type' => 'group',
                'label' => 'Overtime',
                'icon' => 'clock',
                'permission' => 'overtime.view',
                'priority' => 65,
                'children' => [
                    [
                        'label' => 'Overtime Forms',
                        'route' => 'overtime.index',
                        'icon' => 'clipboard-document-list',
                        'active' => request()->routeIs('overtime.index') || request()->routeIs('overtime.detail'),
                        'permission' => ['overtime.view-all', 'overtime.view'],
                    ],
                    [
                        'label' => 'Overtime Summary',
                        'route' => 'overtime.summary',
                        'icon' => 'chart-bar',
                        'active' => request()->routeIs('overtime.summary'),
                        'permission' => ['overtime.view-all'],
                    ],
                    [
                        'label' => 'Import Actual',
                        'route' => 'actual.import.form',
                        'icon' => 'arrow-up-tray',
                        'active' => request()->routeIs('actual.import.form'),
                        'permission' => 'overtime.push-to-payroll',
                    ],
                ],
            ],

            [
                'type' => 'group',
                'label' => 'Personnel Management',
                'icon' => 'user-group',
                'permission' => 'personnel.view',
                'priority' => 63,
                'children' => [
                    [
                        'label' => 'Employee Trainings',
                        'route' => 'employee_trainings.index',
                        'icon' => 'academic-cap',
                        'active' => request()->routeIs('employee_trainings.*'),
                        'permission' => 'training.view',
                    ],
                    [
                        'label' => 'Important Documents',
                        'route' => 'hrd.importantDocs.index',
                        'icon' => 'folder-open',
                        'active' => request()->routeIs('hrd.importantDocs.index'),
                        'permission' => 'document.view',
                    ],
                ],
            ],
            [
                'type' => 'group',
                'label' => 'Facility Management',
                'icon' => 'building-office',
                'permission' => 'employee.view-any',
                'priority' => 62,
                'children' => [
                    [
                        'label' => 'Locker Dashboard',
                        'route' => 'lockers.dashboard',
                        'icon' => 'view-columns',
                        'active' => request()->routeIs('lockers.dashboard'),
                        'permission' => 'employee.view-any',
                    ],
                    [
                        'label' => 'Locker Settings',
                        'route' => 'lockers.manage',
                        'icon' => 'cog-8-tooth',
                        'active' => request()->routeIs('lockers.manage'),
                        'permission' => 'employee.view-any',
                    ],
                    [
                        'label' => 'Locker Audit',
                        'route' => 'lockers.audit',
                        'icon' => 'clipboard-document-list',
                        'active' => request()->routeIs('lockers.audit'),
                        'permission' => 'employee.view-any',
                    ],
                ],
            ],

            // Section: Oversight & Compliance
            ['type' => 'divider', 'label' => 'Oversight'],
            [
                'type' => 'group',
                'label' => 'Performance & Evaluation',
                'icon' => 'chart-bar',
                'permission' => ['evaluation.view-any', 'evaluation.view-department'],
                'priority' => 70,
                'children' => [
                    [
                        'label' => 'Unified Evaluations',
                        'route' => 'evaluation.index',
                        'icon' => 'clipboard-document-list',
                        'active' => request()->routeIs('evaluation.*'),
                        'permission' => ['evaluation.view-any', 'evaluation.view-department', 'evaluation.view-regular', 'evaluation.view-yayasan', 'evaluation.view-magang'],
                    ],
                    [
                        'label' => 'Export JPayroll',
                        'route' => 'evaluation.jpayroll.select',
                        'icon' => 'arrow-down-tray',
                        'active' => request()->routeIs('evaluation.jpayroll.*'),
                        'permission' => ['evaluation.export-jpayroll'],
                    ],
                ],
            ],
            [
                'type' => 'group',
                'label' => 'Compliance & Documentation',
                'icon' => 'shield-check',
                'permission' => 'compliance.view',
                'priority' => 60,
                'children' => [
                    [
                        'label' => 'Dashboard',
                        'route' => 'compliance.dashboard',
                        'icon' => 'chart-bar',
                        'active' => request()->routeIs('compliance.dashboard'),
                        'permission' => 'compliance.view',
                    ],
                    [
                        'label' => 'Departments',
                        'route' => 'departments.index',
                        'icon' => 'building-office-2',
                        'active' => request()->routeIs('departments.*'),
                        'permission' => 'compliance.view',
                    ],
                    [
                        'label' => 'Requirements',
                        'route' => 'requirements.index',
                        'icon' => 'clipboard-document-list',
                        'active' => request()->routeIs('requirements.*'),
                        'permission' => 'compliance.view',
                    ],
                    [
                        'label' => 'Review Uploads',
                        'route' => 'requirement-uploads.review',
                        'icon' => 'inbox-arrow-down',
                        'active' => request()->routeIs('requirement-uploads.review'),
                        'permission' => 'compliance.review-uploads',
                    ],
                ],
            ],
        ];
    }

    /**
     * Get menu for guest users
     */
    private static function getGuestMenu(): array
    {
        return [
            [
                'type' => 'single',
                'label' => 'Login',
                'route' => 'login',
                'icon' => 'lock',
                'active' => request()->routeIs('login'),
            ],
        ];
    }

    /**
     * Apply visibility filtering to the menu.
     *
     * Priority order per item:
     *   1. 'permission' key → $user->can($item['permission'])
     *      Use this when a Spatie permission already guards the route —
     *      the same permission controls nav visibility and route access.
     *   2. 'roles' key     → $user->hasAnyRole($item['roles'])
     *      Legacy fallback for sections not yet migrated to proper permissions.
     *   3. Neither         → hidden (super-admin always sees via bypass below).
     *
     * Migration path: replace 'roles' with 'permission' on a menu item once its
     * route is guarded by that Spatie permission.
     */
    private static function applyRoleBasedFiltering(array $menu, $user): array
    {
        // Super-admin sees everything
        if ($user->hasRole('super-admin')) {
            return collect($menu)->map(function ($item) {
                if ($item['type'] === 'single' && isset($item['route'])) {
                    // Item active state is already pre-calculated in getBaseMenuStructure

                }
                if (isset($item['children'])) {
                    $item['children'] = collect($item['children'])->map(function ($child) {
                        if (isset($child['route'])) {
                            // Child active state is already pre-calculated in getBaseMenuStructure
                        }

                        return $child;
                    })->toArray();
                }

                return $item;
            })->toArray();
        }

        // Resolve visibility: 'permission' beats 'roles'
        $canSee = function (array $item) use ($user): bool {
            if (isset($item['permission'])) {
                if (is_array($item['permission'])) {
                    return $user->hasAnyPermission($item['permission']);
                }

                return $user->can($item['permission']);
            }
            if (isset($item['roles'])) {
                if (in_array('all', $item['roles'], true)) {
                    return true;
                }

                return $user->hasAnyRole($item['roles']);
            }

            return false;
        };

        // Step 1: map — filter group children (supports nested sub-groups)
        $menu = collect($menu)->map(function ($item) use ($canSee) {
            if ($item['type'] === 'group' && isset($item['children'])) {
                $item['children'] = collect($item['children'])
                    ->map(function ($child) use ($canSee) {
                        if (($child['type'] ?? null) === 'group' && isset($child['children'])) {
                            $child['children'] = collect($child['children'])
                                ->filter(fn ($sub) => $canSee($sub))
                                ->values()
                                ->toArray();
                        }

                        return $child;
                    })
                    ->filter(function ($child) use ($canSee) {
                        if (($child['type'] ?? null) === 'group') {
                            return ! empty($child['children']);
                        }

                        return $canSee($child);
                    })
                    ->values()
                    ->toArray();
            }

            return $item;
        })->toArray();

        // Step 2: filter — drop invisible top-level items and now-empty groups
        return collect($menu)->filter(function ($item) use ($canSee) {
            if ($item['type'] === 'divider') {
                return true;
            }
            if ($item['type'] === 'group') {
                return ! empty($item['children']);
            }

            return $canSee($item);
        })->values()->toArray();
    }

    /**
     * Public entry point for the QuickAccess Livewire component.
     * Returns the scored + pinned items array for the given user.
     */
    public static function getQuickAccessItems($user): array
    {
        $menu = self::applyRoleBasedFiltering(self::getBaseMenuStructure(), $user);
        $menu = self::applySmartDefaults($menu, $user);

        return self::buildQuickAccessItems($menu, $user);
    }

    /**
     * Add Quick Access section based on pins + visit activity, with role-based cold-start fallback.
     */
    private static function addQuickAccessSection(array $menu, $user): array
    {
        $quickItems = self::buildQuickAccessItems($menu, $user);

        array_unshift($menu, [
            'type' => 'quick-access',
            'label' => 'Quick Access',
            'icon' => 'star',
            'items' => $quickItems,
        ]);

        return $menu;
    }

    /**
     * Build the scored+pinned Quick Access items list. Shared by both the full menu pipeline
     * and the standalone Livewire QuickAccess component.
     */
    private static function buildQuickAccessItems(array $menu, $user): array
    {
        $userId = $user->id;
        $userRoles = $user->getRoleNames()->toArray();

        $allowedRoutes = self::buildAllowedRouteMap($menu, $userRoles, $user);

        // ── 1. Pinned items (max 8, always first) ───────────────────────────
        $pinnedRoutes = UserPinnedRoute::where('user_id', $userId)
            ->orderBy('pinned_at', 'desc')
            ->limit(8)
            ->pluck('route_name')
            ->toArray();

        $quickItems = [];
        foreach ($pinnedRoutes as $routeName) {
            if (isset($allowedRoutes[$routeName])) {
                $item = $allowedRoutes[$routeName];
                $item['pinned'] = true;
                $quickItems[] = $item;
            }
        }
        $pinnedRouteNames = array_column($quickItems, 'route');

        // ── 2. Activity-scored items (fill up to 8 total) ───────────────────
        $topVisits = UserPageVisit::where('user_id', $userId)
            ->orderByRaw('(visit_count * 2) + (10 / (DATEDIFF(NOW(), last_visited_at) + 1)) DESC')
            ->limit(15)
            ->get();

        foreach ($topVisits as $visit) {
            if (count($quickItems) >= 8) {
                break;
            }
            if (in_array($visit->route_name, $pinnedRouteNames)) {
                continue;
            }
            if (! isset($allowedRoutes[$visit->route_name])) {
                continue;
            }

            $item = $allowedRoutes[$visit->route_name];
            $item['pinned'] = false;
            $quickItems[] = $item;
        }

        // ── 3. Role-based cold-start fallback (fill up to 6 total) ───────────
        if (count($quickItems) < 6) {
            $existingRoutes = array_column($quickItems, 'route');
            foreach ($allowedRoutes as $routeName => $item) {
                if (count($quickItems) >= 6) {
                    break;
                }
                if ($routeName === 'home' || in_array($routeName, $existingRoutes, true)) {
                    continue;
                }
                $item['pinned'] = false;
                $quickItems[] = $item;
            }
        }

        return $quickItems;
    }

    /**
     * Get all accessible navigation modules for the user, grouped by their section/group.
     * Used by the Quick Access Add Shortcut search modal on the /home dashboard.
     */
    public static function getAllAccessibleModules($user): array
    {
        if (! $user) {
            return [];
        }

        $menu = self::applyRoleBasedFiltering(self::getBaseMenuStructure(), $user);
        $pinnedRoutes = UserPinnedRoute::where('user_id', $user->id)
            ->pluck('route_name')
            ->toArray();

        $modules = [];
        $currentSection = 'General';

        foreach ($menu as $item) {
            if ($item['type'] === 'divider') {
                $currentSection = $item['label'] ?? 'General';
                continue;
            }

            if ($item['type'] === 'single' && isset($item['route'])) {
                if ($item['route'] === 'home') {
                    continue;
                }
                $modules[] = [
                    'label' => $item['label'],
                    'route' => $item['route'],
                    'icon' => $item['icon'] ?? 'circle',
                    'section' => $currentSection,
                    'is_pinned' => in_array($item['route'], $pinnedRoutes),
                ];
            }

            if ($item['type'] === 'group' && isset($item['children'])) {
                $groupLabel = $item['label'] ?? $currentSection;
                foreach ($item['children'] as $child) {
                    if (($child['type'] ?? null) === 'group' && isset($child['children'])) {
                        $subLabel = $child['label'] ?? $groupLabel;
                        foreach ($child['children'] as $sub) {
                            if (! isset($sub['route'])) {
                                continue;
                            }
                            $modules[] = [
                                'label' => $sub['label'],
                                'route' => $sub['route'],
                                'icon' => $sub['icon'] ?? ($child['icon'] ?? 'circle'),
                                'section' => $subLabel,
                                'is_pinned' => in_array($sub['route'], $pinnedRoutes),
                            ];
                        }
                        continue;
                    }
                    if (! isset($child['route'])) {
                        continue;
                    }
                    $modules[] = [
                        'label' => $child['label'],
                        'route' => $child['route'],
                        'icon' => $child['icon'] ?? ($item['icon'] ?? 'circle'),
                        'section' => $groupLabel,
                        'is_pinned' => in_array($child['route'], $pinnedRoutes),
                    ];
                }
            }
        }

        return $modules;
    }

    /**
     * Build a flat map of [route_name => item_array] for all routes accessible to this user.
     * The $menu has already been role-filtered by applyRoleBasedFiltering() before this runs.
     */
    private static function buildAllowedRouteMap(array $menu, array $userRoles, $user): array
    {
        $map = [];

        foreach ($menu as $item) {
            if ($item['type'] === 'single' && isset($item['route'])) {
                $map[$item['route']] = [
                    'label' => $item['label'],
                    'route' => $item['route'],
                    'icon' => $item['icon'] ?? 'circle',
                    'section' => 'General',
                    'active' => $item['active'] ?? request()->routeIs($item['route']),
                ];
            }

            if ($item['type'] === 'group' && isset($item['children'])) {
                $groupLabel = $item['label'] ?? 'General';
                foreach ($item['children'] as $child) {
                    if (($child['type'] ?? null) === 'group' && isset($child['children'])) {
                        $subLabel = $child['label'] ?? $groupLabel;
                        foreach ($child['children'] as $sub) {
                            if (! isset($sub['route'])) {
                                continue;
                            }
                            $map[$sub['route']] = [
                                'label' => $sub['label'],
                                'route' => $sub['route'],
                                'icon' => $sub['icon'] ?? ($child['icon'] ?? 'circle'),
                                'section' => $subLabel,
                                'active' => $sub['active'] ?? request()->routeIs($sub['route']),
                            ];
                        }
                        continue;
                    }
                    if (! isset($child['route'])) {
                        continue;
                    }
                    $map[$child['route']] = [
                        'label' => $child['label'],
                        'route' => $child['route'],
                        'icon' => $child['icon'] ?? ($item['icon'] ?? 'circle'),
                        'section' => $groupLabel,
                        'active' => $child['active'] ?? request()->routeIs($child['route']),
                    ];
                }
            }
        }

        return $map;
    }

    /**
     * Auto-expand groups that contain the currently active page.
     * All other groups default to collapsed.
     */
    private static function applySmartDefaults(array $menu, $user): array
    {
        $isInspectorOnly = $user && $user->can('fleet.inspect') && ! $user->can('fleet.manage');

        foreach ($menu as &$item) {
            if ($item['type'] === 'group' && isset($item['children'])) {
                $hasActiveChild = false;
                foreach ($item['children'] as &$child) {
                    if (($child['type'] ?? null) === 'group' && isset($child['children'])) {
                        $subActive = collect($child['children'])
                            ->contains(fn ($sub) => $sub['active'] ?? false);
                        $child['defaultOpen'] = $subActive;
                        if ($subActive) {
                            $hasActiveChild = true;
                        }
                    } elseif ($child['active'] ?? false) {
                        $hasActiveChild = true;
                    }
                }
                unset($child);

                $item['defaultOpen'] = $hasActiveChild;

                if ($isInspectorOnly) {
                    foreach ($item['children'] as &$child) {
                        if (($child['route'] ?? '') === 'vehicles.index') {
                            $child['route'] = 'vehicles.scan';
                            $child['label'] = 'P2H Armada';
                        }
                    }
                }
            }
        }

        return $menu;
    }

    /**
     * Ensure all menu items have required keys to prevent undefined array key errors
     */
    private static function ensureRequiredKeys(array $menu): array
    {
        return collect($menu)->map(function ($item) {
            // Ensure basic keys exist for all item types (don't set default roles)
            $defaults = [
                'active' => false,
                'priority' => 0,
            ];

            // Only merge defaults that don't override existing values
            foreach ($defaults as $key => $value) {
                if (! isset($item[$key])) {
                    $item[$key] = $value;
                }
            }

            // Handle Quick Access items
            if (isset($item['items']) && is_array($item['items'])) {
                $item['items'] = collect($item['items'])->map(function ($quickItem) {
                    return array_merge([
                        'active' => false,
                        'icon' => 'circle',
                        'label' => 'Unknown',
                        'route' => '#',
                    ], $quickItem);
                })->toArray();
            }

            // Handle group children (and nested sub-groups)
            if (isset($item['children']) && is_array($item['children'])) {
                $item['children'] = collect($item['children'])->map(function ($child) {
                    if (($child['type'] ?? null) === 'group' && isset($child['children']) && is_array($child['children'])) {
                        $child['children'] = collect($child['children'])->map(function ($sub) {
                            return array_merge([
                                'active' => false,
                                'icon' => 'circle',
                                'label' => 'Unknown',
                                'route' => '#',
                            ], $sub);
                        })->toArray();

                        return array_merge([
                            'active' => false,
                            'defaultOpen' => false,
                            'icon' => 'circle',
                            'label' => 'Unknown',
                        ], $child);
                    }

                    // Don't set default roles for children either
                    return array_merge([
                        'active' => false,
                        'icon' => 'circle',
                        'label' => 'Unknown',
                        'route' => '#',
                    ], $child);
                })->toArray();
            }

            // Ensure group-specific keys
            if ($item['type'] === 'group') {
                if (! isset($item['defaultOpen'])) {
                    $item['defaultOpen'] = false;
                }
                if (! isset($item['children'])) {
                    $item['children'] = [];
                }
            }

            return $item;
        })->toArray();
    }

    /**
     * Get menu item by route name
     */
    public static function getMenuItemByRoute(string $routeName): ?array
    {
        $menu = self::getPersonalizedMenu();

        foreach ($menu as $item) {
            if ($item['type'] === 'single' && isset($item['route']) && $item['route'] === $routeName) {
                return $item;
            }

            if (isset($item['children'])) {
                foreach ($item['children'] as $child) {
                    if (($child['type'] ?? null) === 'group' && isset($child['children'])) {
                        foreach ($child['children'] as $sub) {
                            if (isset($sub['route']) && $sub['route'] === $routeName) {
                                return $sub;
                            }
                        }
                        continue;
                    }
                    if (isset($child['route']) && $child['route'] === $routeName) {
                        return $child;
                    }
                }
            }

            if (isset($item['items'])) {
                foreach ($item['items'] as $quickItem) {
                    if (isset($quickItem['route']) && $quickItem['route'] === $routeName) {
                        return $quickItem;
                    }
                }
            }
        }

        return null;
    }

    /**
     * Get a flat list of all visible menu items for client-side search indexing.
     */
    public static function getSearchableMenu(): array
    {
        $menu = self::getPersonalizedMenu();
        $flat = [];

        foreach ($menu as $item) {
            if ($item['type'] === 'single' && isset($item['route'])) {
                $flat[] = [
                    'label' => $item['label'],
                    'route' => $item['route'],
                    'params' => $item['params'] ?? [],
                    'icon' => $item['icon'] ?? 'circle',
                    'active' => $item['active'] ?? false,
                ];
            }

            if ($item['type'] === 'group' && isset($item['children'])) {
                foreach ($item['children'] as $child) {
                    if (($child['type'] ?? null) === 'group' && isset($child['children'])) {
                        foreach ($child['children'] as $sub) {
                            if (! isset($sub['route'])) {
                                continue;
                            }
                            $flat[] = [
                                'label' => $sub['label'],
                                'route' => $sub['route'],
                                'params' => $sub['params'] ?? [],
                                'icon' => $sub['icon'] ?? 'circle',
                                'active' => $sub['active'] ?? false,
                                'parent_label' => $item['label'] . ' / ' . $child['label'],
                            ];
                        }
                        continue;
                    }
                    if (! isset($child['route'])) {
                        continue;
                    }
                    $flat[] = [
                        'label' => $child['label'],
                        'route' => $child['route'],
                        'params' => $child['params'] ?? [],
                        'icon' => $child['icon'] ?? 'circle',
                        'active' => $child['active'] ?? false,
                        'parent_label' => $item['label'],
                    ];
                }
            }
        }

        return $flat;
    }
}
