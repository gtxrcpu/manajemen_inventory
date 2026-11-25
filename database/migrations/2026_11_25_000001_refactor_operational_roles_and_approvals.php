<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $now = now();
            $finalRoles = [
                'super_admin' => 'Super Admin',
                'staff_gudang' => 'Staff Gudang',
                'spvgudang' => 'SPV Gudang',
                'picoutlet' => 'PIC Outlet',
                'purchasing' => 'Purchasing',
                'finance' => 'Finance',
                'management' => 'Management',
            ];

            foreach ($finalRoles as $name => $label) {
                $roleId = DB::table('roles')->where('name', $name)->value('id');
                if ($roleId) {
                    DB::table('roles')->where('id', $roleId)->update(['label' => $label, 'updated_at' => $now]);
                } else {
                    DB::table('roles')->insert([
                        'name' => $name, 'label' => $label, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }

            foreach ([
                'pic_warehouse' => ['spvgudang', true],
                'picgudang' => ['spvgudang', true],
                'pic_outlet' => ['picoutlet', true],
                'staff_outlet' => ['picoutlet', false],
                'staffoutlet' => ['picoutlet', false],
                'supervisor_finance' => ['finance', false],
            ] as $legacyName => [$currentName, $mergePermissions]) {
                $legacyId = DB::table('roles')->where('name', $legacyName)->value('id');
                if (! $legacyId) continue;

                $currentId = DB::table('roles')->where('name', $currentName)->value('id');
                DB::table('role_user')->where('role_id', $legacyId)->pluck('user_id')->each(
                    fn ($userId) => DB::table('role_user')->insertOrIgnore(['role_id' => $currentId, 'user_id' => $userId]),
                );

                if ($mergePermissions) {
                    DB::table('permission_role')->where('role_id', $legacyId)->pluck('permission_id')->each(
                        fn ($permissionId) => DB::table('permission_role')->insertOrIgnore(['role_id' => $currentId, 'permission_id' => $permissionId]),
                    );
                }

                DB::table('permission_role')->where('role_id', $legacyId)->delete();
                DB::table('role_user')->where('role_id', $legacyId)->delete();
                DB::table('roles')->where('id', $legacyId)->delete();
            }

            $scopedRoleIds = DB::table('roles')->whereIn('name', ['staff_gudang', 'spvgudang', 'picoutlet'])->pluck('id', 'name');
            $superAdminRoleId = DB::table('roles')->where('name', 'super_admin')->value('id');
            $scopedUserIds = DB::table('role_user')->whereIn('role_id', $scopedRoleIds->values())->distinct()->pluck('user_id');
            foreach ($scopedUserIds as $userId) {
                $user = DB::table('users')->where('id', $userId)->first(['id', 'location_id']);
                if (! $user) continue;

                if ($superAdminRoleId && DB::table('role_user')->where('user_id', $userId)->where('role_id', $superAdminRoleId)->exists()) {
                    DB::table('role_user')->where('user_id', $userId)->whereIn('role_id', $scopedRoleIds->values())->delete();
                    continue;
                }

                $locationType = $user->location_id
                    ? DB::table('locations')->where('id', $user->location_id)->where('is_active', true)->whereNull('deleted_at')->value('type')
                    : null;
                $preferredRole = $locationType === 'warehouse'
                    ? ($scopedRoleIds['spvgudang'] ?? $scopedRoleIds['staff_gudang'] ?? null)
                    : ($locationType === 'outlet' ? ($scopedRoleIds['picoutlet'] ?? null) : null);

                if (! $preferredRole || ! DB::table('role_user')->where('user_id', $userId)->where('role_id', $preferredRole)->exists()) {
                    DB::table('role_user')->where('user_id', $userId)->whereIn('role_id', $scopedRoleIds->values())->delete();
                    DB::table('users')->where('id', $userId)->update(['is_active' => false, 'updated_at' => $now]);
                    continue;
                }

                // Location-scoped accounts must have exactly one role; remove any
                // extra role that could otherwise broaden their permissions.
                DB::table('role_user')->where('user_id', $userId)->where('role_id', '<>', $preferredRole)->delete();
            }

            foreach ($finalRoles as $name => $label) {
                DB::table('roles')->where('name', $name)->update(['label' => $label, 'updated_at' => $now]);
            }

            $permissionRoles = [
                'app.access' => array_keys($finalRoles),
                'users.manage' => ['super_admin'],
                'stock.manage' => ['super_admin', 'staff_gudang'],
                'stock-in.approve' => ['super_admin', 'picoutlet'],
                'opname.manage' => ['super_admin', 'staff_gudang', 'picoutlet'],
                'opname.approve' => ['super_admin', 'spvgudang', 'management', 'finance'],
                'opname.view' => array_keys($finalRoles),
                'adjust.manage' => ['super_admin'],
                'transfer.manage' => ['super_admin', 'staff_gudang'],
                'transfer.approve' => ['super_admin', 'spvgudang'],
                'transfer.receive' => ['super_admin', 'picoutlet'],
                'transfer.resolve_discrepancy' => ['super_admin', 'purchasing'],
                'disposal.manage' => ['super_admin', 'staff_gudang', 'picoutlet'],
                'disposal.approve' => ['super_admin', 'spvgudang', 'management', 'finance'],
                'disposal.view' => ['super_admin', 'staff_gudang', 'spvgudang', 'picoutlet', 'management', 'purchasing', 'finance'],
                'disposal.resolve' => ['super_admin', 'purchasing', 'finance'],
                'purchasing.manage' => ['super_admin', 'purchasing'],
                'purchase-request.approve' => ['super_admin', 'management'],
                'invoice.view' => ['super_admin', 'purchasing', 'finance'],
                'invoice.manage' => ['super_admin', 'purchasing'],
                'invoice.review' => ['super_admin', 'finance'],
                'invoice.payment.manage' => ['super_admin', 'finance'],
                'finance.valuation.view' => ['super_admin', 'finance'],
                'reports.view' => ['super_admin', 'staff_gudang', 'spvgudang', 'picoutlet', 'management', 'purchasing'],
                'low_stock.view' => ['super_admin', 'staff_gudang', 'spvgudang', 'picoutlet', 'purchasing'],
                'low_stock.manage' => ['super_admin'],
                'whatsapp.manage' => ['super_admin'],
            ];
            $permissionLabels = [
                'app.access' => 'Access application pages',
                'users.manage' => 'Manage users and roles',
                'stock.manage' => 'Record stock movements',
                'stock-in.approve' => 'Approve outlet stock receipts',
                'opname.manage' => 'Create and count stock opname',
                'opname.approve' => 'Review and approve stock opname',
                'opname.view' => 'View approved stock opname history',
                'adjust.manage' => 'Manage stock adjustments',
                'transfer.manage' => 'Dispatch stock transfers',
                'transfer.approve' => 'Approve warehouse stock transfers before dispatch',
                'transfer.receive' => 'Receive stock transfers at outlets',
                'transfer.resolve_discrepancy' => 'Resolve stock transfer discrepancies',
                'disposal.manage' => 'Submit stock write-off and supplier return requests',
                'disposal.approve' => 'Review stock write-off and supplier return requests',
                'disposal.view' => 'View supplier return and claim tracking',
                'disposal.resolve' => 'Record supplier return claim outcomes',
                'purchasing.manage' => 'Create purchase requests and orders',
                'purchase-request.approve' => 'Review and approve purchase requests',
                'invoice.view' => 'View supplier purchase invoices',
                'invoice.manage' => 'Create and submit supplier purchase invoices',
                'invoice.review' => 'Review supplier purchase invoices and view inventory quantities for valuation',
                'invoice.payment.manage' => 'Record supplier invoice payments',
                'finance.valuation.view' => 'View inventory valuation',
                'reports.view' => 'View inventory and operational reports',
                'low_stock.view' => 'View low stock alerts and history',
                'low_stock.manage' => 'Manage per-location minimum stock thresholds',
                'whatsapp.manage' => 'Configure WhatsApp low stock alerts',
            ];

            foreach ($permissionRoles as $permissionName => $roleNames) {
                $permissionId = DB::table('permissions')->where('name', $permissionName)->value('id');
                if (! $permissionId) {
                    $permissionId = DB::table('permissions')->insertGetId([
                        'name' => $permissionName,
                        'label' => $permissionLabels[$permissionName] ?? $permissionName,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                DB::table('permission_role')->where('permission_id', $permissionId)->delete();
                $roleIds = DB::table('roles')->whereIn('name', $roleNames)->pluck('id');
                foreach ($roleIds as $roleId) {
                    DB::table('permission_role')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
                }
            }
        });
    }

    public function down(): void
    {
        // User and permission assignments are intentionally not rolled back.
    }
};
