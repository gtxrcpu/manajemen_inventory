<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissionId = DB::table('permissions')->where('name', 'reports.view')->value('id');
        $financeRoleId = DB::table('roles')->where('name', 'finance')->value('id');

        if ($permissionId && $financeRoleId) {
            DB::table('permission_role')->insertOrIgnore([
                'permission_id' => $permissionId,
                'role_id' => $financeRoleId,
            ]);
        }
    }

    public function down(): void
    {
        $permissionId = DB::table('permissions')->where('name', 'reports.view')->value('id');
        $financeRoleId = DB::table('roles')->where('name', 'finance')->value('id');

        if ($permissionId && $financeRoleId) {
            DB::table('permission_role')->where('permission_id', $permissionId)->where('role_id', $financeRoleId)->delete();
        }
    }
};
