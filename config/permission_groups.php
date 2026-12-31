<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Permission Group Definitions
    |--------------------------------------------------------------------------
    |
    | Maps human-readable module labels to their permission prefix(es).
    | Any permission whose name starts with the given prefix is automatically
    | placed in that group — no code changes needed when adding new permissions.
    |
    | To add a new module: add a single entry here, seed the new permissions,
    | and they will appear in the Role and User management UIs automatically.
    |
    | Order of this array controls the display order in the admin UI.
    |
    */
    'groups' => [
        'Evaluation & Discipline' => ['evaluation.'],
        'Purchase Request' => ['pr.'],
        'Overtime' => ['overtime.'],
        'Approval Engine' => ['approval.'],
        'Inventory & Assets' => ['inventory.'],
        'Quality Control' => ['qc.'],
        'Production' => ['production.'],
        'Procurement Extras' => ['po.', 'purchasing.'],
        'Finance & Budget' => ['budget.', 'expense.', 'invoice.'],
        'Operations' => ['ops.', 'spk.'],
        'Personnel' => ['personnel.', 'training.', 'document.'],
        'Compliance' => ['compliance.'],
        'User Management' => ['user.'],
        'Roles & Permissions' => ['role.', 'permission.'],
        'Departments' => ['department.'],
        'Employees' => ['employee.'],
    ],

];
