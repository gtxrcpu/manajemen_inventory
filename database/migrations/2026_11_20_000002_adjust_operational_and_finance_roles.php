<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $now = now();
            $picOutlet = DB::table('roles')->where('name', 'pic_outlet')->first();
            if (! $picOutlet) {
                $picOutletId = DB::table('roles')->insertGetId([
                    'name' => 'pic_outlet', 'label' => 'PIC Outlet', 'created_at' => $now, 'updated_at' => $now,
                ]);
            } else {
                $picOutletId = (int) $picOutlet->id;
            }

            $supervisorFinance = DB::table('roles')->where('name', 'supervisor_finance')->first();
            if (! $supervisorFinance) {
                $supervisorFinanceId = DB::table('roles')->insertGetId([
                    'name' => 'supervisor_finance', 'label' => 'Supervisor Finance', 'created_at' => $now, 'updated_at' => $now,
                ]);
            } else {
                $supervisorFinanceId = (int) $supervisorFinance->id;
                DB::table('roles')->where('id', $supervisorFinanceId)->update(['label' => 'Supervisor Finance', 'updated_at' => $now]);
            }

            DB::table('roles')->where('name', 'pic_warehouse')->update(['label' => 'Supervisor Gudang', 'updated_at' => $now]);

            $staffOutletId = DB::table('roles')->where('name', 'staff_outlet')->value('id');
            if ($staffOutletId) {
                DB::table('role_user')->where('role_id', $staffOutletId)->pluck('user_id')->each(function ($userId) use ($picOutletId): void {
                    DB::table('role_user')->insertOrIgnore(['role_id' => $picOutletId, 'user_id' => $userId]);
                });
                DB::table('role_user')->where('role_id', $staffOutletId)->delete();
                DB::table('roles')->where('id', $staffOutletId)->delete();
            }

            DB::table('permissions')->updateOrInsert(
                ['name' => 'finance.valuation.view'],
                ['label' => 'View inventory valuation', 'created_at' => $now, 'updated_at' => $now],
            );
            $permissionIds = DB::table('permissions')->whereIn('name', [
                'app.access', 'reports.view', 'invoice.view', 'invoice.review', 'finance.valuation.view', 'opname.manage', 'opname.view', 'opname.approve',
                'stock-in.approve', 'low_stock.view', 'transfer.receive',
            ])->pluck('id', 'name');
            $grants = [
                $picOutletId => ['app.access', 'opname.manage', 'opname.view', 'opname.approve', 'stock-in.approve', 'low_stock.view', 'transfer.receive'],
                $supervisorFinanceId => ['app.access', 'reports.view', 'invoice.view', 'invoice.review', 'finance.valuation.view', 'opname.view', 'opname.approve'],
            ];
            $financeId = DB::table('roles')->where('name', 'finance')->value('id');
            if ($financeId && isset($permissionIds['finance.valuation.view'])) {
                DB::table('permission_role')->insertOrIgnore(['role_id' => $financeId, 'permission_id' => $permissionIds['finance.valuation.view']]);
            }
            foreach ($grants as $roleId => $permissionNames) {
                foreach ($permissionNames as $permissionName) {
                    if (isset($permissionIds[$permissionName])) {
                        DB::table('permission_role')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permissionIds[$permissionName]]);
                    }
                }
            }

            if (isset($permissionIds['reports.view'])) {
                DB::table('permission_role')->where('role_id', DB::table('roles')->where('name', 'finance')->value('id'))
                    ->where('permission_id', $permissionIds['reports.view'])->delete();
            }
            foreach (['invoice.review', 'opname.approve'] as $permissionName) {
                if (isset($permissionIds[$permissionName])) {
                    DB::table('permission_role')->where('role_id', DB::table('roles')->where('name', 'finance')->value('id'))
                        ->where('permission_id', $permissionIds[$permissionName])->delete();
                }
            }
        });
    }

    public function down(): void
    {
        // Role assignments and finance review history are intentionally not reversed.
    }
};
