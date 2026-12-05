<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AdminRoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissionNames = [
            'admin.access',
            'clinic-submissions.view',
            'clinic-submissions.create',
            'clinic-submissions.update',
            'clinic-submissions.delete',
            'contact-inquiries.view',
            'contact-inquiries.create',
            'contact-inquiries.update',
            'contact-inquiries.delete',
            'admin-users.manage',
            'outbound-leads.view',
            'outbound-leads.create',
            'outbound-leads.update',
            'outbound-leads.assign',
            'outbound-leads.delete',
            'outbound-activities.view',
            'outbound-activities.create',
            'outbound-sales.view',
            'outbound-sales.create',
            'outbound-sales.update',
            'outbound-sales.transactions',
            'sales-reports.view',
            'sales-targets.manage',
        ];

        $permissions = collect($permissionNames)->map(
            fn (string $name) => Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']),
        );

        $superAdmin = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $coldCaller = Role::firstOrCreate(['name' => 'cold-caller', 'guard_name' => 'web']);
        $salesManager = Role::firstOrCreate(['name' => 'sales-manager', 'guard_name' => 'web']);

        $superAdmin->syncPermissions($permissions);
        $admin->syncPermissions($permissions->reject(
            fn (Permission $permission) => str_ends_with($permission->name, '.delete')
                || $permission->name === 'admin-users.manage'
                || str_starts_with($permission->name, 'outbound-leads.')
                || str_starts_with($permission->name, 'outbound-activities.')
                || str_starts_with($permission->name, 'outbound-sales.')
                || str_starts_with($permission->name, 'sales-'),
        ));
        $coldCaller->syncPermissions($permissions->filter(
            fn (Permission $permission) => in_array($permission->name, [
                'outbound-leads.view',
                'outbound-leads.create',
                'outbound-leads.update',
                'outbound-activities.view',
                'outbound-activities.create',
                'outbound-sales.view',
                'outbound-sales.create',
                'outbound-sales.update',
                'sales-reports.view',
            ], true),
        ));
        $salesManager->syncPermissions($permissions->filter(
            fn (Permission $permission) => (str_starts_with($permission->name, 'outbound-')
                && $permission->name !== 'outbound-leads.delete')
                || str_starts_with($permission->name, 'sales-'),
        ));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
