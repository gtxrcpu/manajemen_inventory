<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Location;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $appAccess = Permission::updateOrCreate(
            ['name' => 'app.access'],
            ['label' => 'Access application pages'],
        );

        $roles = [
            'super_admin' => 'Super Admin',
            'staff_gudang' => 'Staff Gudang',
            'spvgudang' => 'SPV Gudang',
            'picoutlet' => 'PIC Outlet',
            'management' => 'Management',
            'purchasing' => 'Purchasing',
            'finance' => 'Finance',
        ];

        foreach ($roles as $name => $label) {
            $role = Role::updateOrCreate(['name' => $name], ['label' => $label]);
            $role->permissions()->syncWithoutDetaching([$appAccess->id]);
        }

        $this->mergeLegacyRole('pic_warehouse', 'spvgudang', true);
        $this->mergeLegacyRole('picgudang', 'spvgudang', true);
        $this->mergeLegacyRole('pic_outlet', 'picoutlet', true);
        $this->mergeLegacyRole('staff_outlet', 'picoutlet', false);
        $this->mergeLegacyRole('staffoutlet', 'picoutlet', false);
        $this->mergeLegacyRole('supervisor_finance', 'finance', false);
        $this->normalizeLocationScopedUsers();

        $userManagement = Permission::updateOrCreate(
            ['name' => 'users.manage'],
            ['label' => 'Manage users and roles'],
        );

        Role::where('name', 'super_admin')->firstOrFail()
            ->permissions()->syncWithoutDetaching([$userManagement->id]);

        Role::where('name', '!=', 'super_admin')->each(
            fn (Role $role) => $role->permissions()->detach($userManagement->id),
        );

        $stockManagement = Permission::updateOrCreate(
            ['name' => 'stock.manage'],
            ['label' => 'Record stock movements'],
        );
        Role::whereIn('name', ['super_admin', 'staff_gudang'])->each(
            fn (Role $role) => $role->permissions()->syncWithoutDetaching([$stockManagement->id]),
        );
        Role::whereNotIn('name', ['super_admin', 'staff_gudang'])->each(
            fn (Role $role) => $role->permissions()->detach($stockManagement->id),
        );

        $stockInApprove = Permission::updateOrCreate(['name' => 'stock-in.approve'], ['label' => 'Approve stock receipts for assigned locations']);
        Role::whereIn('name', ['super_admin', 'spvgudang', 'picoutlet'])->each(
            fn (Role $role) => $role->permissions()->syncWithoutDetaching([$stockInApprove->id]),
        );
        Role::whereNotIn('name', ['super_admin', 'spvgudang', 'picoutlet'])->each(
            fn (Role $role) => $role->permissions()->detach($stockInApprove->id),
        );

        $opnameManage = Permission::updateOrCreate(['name' => 'opname.manage'], ['label' => 'Create and count stock opname']);
        Role::whereIn('name', ['super_admin', 'staff_gudang', 'picoutlet'])->each(
            fn (Role $role) => $role->permissions()->syncWithoutDetaching([$opnameManage->id]),
        );
        Role::whereNotIn('name', ['super_admin', 'staff_gudang', 'picoutlet'])->each(
            fn (Role $role) => $role->permissions()->detach($opnameManage->id),
        );

        $opnameApprove = Permission::updateOrCreate(['name' => 'opname.approve'], ['label' => 'Review and approve stock opname']);
        Role::whereIn('name', ['super_admin', 'spvgudang', 'management', 'finance'])->each(
            fn (Role $role) => $role->permissions()->syncWithoutDetaching([$opnameApprove->id]),
        );
        Role::whereNotIn('name', ['super_admin', 'spvgudang', 'management', 'finance'])->each(
            fn (Role $role) => $role->permissions()->detach($opnameApprove->id),
        );

        $opnameView = Permission::updateOrCreate(['name' => 'opname.view'], ['label' => 'View approved stock opname history']);
        Role::whereIn('name', ['super_admin', 'staff_gudang', 'spvgudang', 'picoutlet', 'management', 'finance', 'purchasing'])
            ->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching([$opnameView->id]));
        Role::whereNotIn('name', ['super_admin', 'staff_gudang', 'spvgudang', 'picoutlet', 'management', 'finance', 'purchasing'])
            ->each(fn (Role $role) => $role->permissions()->detach($opnameView->id));

        $adjustmentManage = Permission::updateOrCreate(['name' => 'adjust.manage'], ['label' => 'Manage stock adjustments']);
        Role::where('name', 'super_admin')->firstOrFail()->permissions()->syncWithoutDetaching([$adjustmentManage->id]);
        Role::where('name', '!=', 'super_admin')->each(fn (Role $role) => $role->permissions()->detach($adjustmentManage->id));

        $disposalManage = Permission::updateOrCreate(['name' => 'disposal.manage'], ['label' => 'Submit stock write-off and supplier return requests']);
        Role::whereIn('name', ['super_admin', 'staff_gudang', 'picoutlet'])->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching([$disposalManage->id]));
        Role::whereNotIn('name', ['super_admin', 'staff_gudang', 'picoutlet'])->each(fn (Role $role) => $role->permissions()->detach($disposalManage->id));

        $disposalApprove = Permission::updateOrCreate(['name' => 'disposal.approve'], ['label' => 'Review stock write-off and supplier return requests']);
        Role::whereIn('name', ['super_admin', 'spvgudang', 'management', 'finance'])->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching([$disposalApprove->id]));
        Role::whereNotIn('name', ['super_admin', 'spvgudang', 'management', 'finance'])->each(fn (Role $role) => $role->permissions()->detach($disposalApprove->id));

        $disposalView = Permission::updateOrCreate(['name' => 'disposal.view'], ['label' => 'View supplier return and claim tracking']);
        $disposalViewRoles = ['super_admin', 'staff_gudang', 'spvgudang', 'picoutlet', 'management', 'purchasing', 'finance'];
        Role::whereIn('name', $disposalViewRoles)->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching([$disposalView->id]));
        Role::whereNotIn('name', $disposalViewRoles)->each(fn (Role $role) => $role->permissions()->detach($disposalView->id));

        $disposalResolve = Permission::updateOrCreate(['name' => 'disposal.resolve'], ['label' => 'Record supplier return claim outcomes']);
        Role::whereIn('name', ['super_admin', 'purchasing', 'finance'])->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching([$disposalResolve->id]));
        Role::whereNotIn('name', ['super_admin', 'purchasing', 'finance'])->each(fn (Role $role) => $role->permissions()->detach($disposalResolve->id));

        $purchasingManage = Permission::updateOrCreate(['name' => 'purchasing.manage'], ['label' => 'Create purchase requests and orders']);
        Role::whereIn('name', ['super_admin', 'purchasing'])->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching([$purchasingManage->id]));
        Role::whereNotIn('name', ['super_admin', 'purchasing'])->each(fn (Role $role) => $role->permissions()->detach($purchasingManage->id));

        $purchaseRequestApprove = Permission::updateOrCreate(['name' => 'purchase-request.approve'], ['label' => 'Review and approve purchase requests']);
        Role::whereIn('name', ['super_admin', 'management'])->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching([$purchaseRequestApprove->id]));
        Role::whereNotIn('name', ['super_admin', 'management'])->each(fn (Role $role) => $role->permissions()->detach($purchaseRequestApprove->id));

        $invoiceView = Permission::updateOrCreate(['name' => 'invoice.view'], ['label' => 'View supplier purchase invoices']);
        Role::whereIn('name', ['super_admin', 'purchasing', 'finance'])->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching([$invoiceView->id]));
        Role::whereNotIn('name', ['super_admin', 'purchasing', 'finance'])->each(fn (Role $role) => $role->permissions()->detach($invoiceView->id));

        $invoiceManage = Permission::updateOrCreate(['name' => 'invoice.manage'], ['label' => 'Create and submit supplier purchase invoices']);
        Role::whereIn('name', ['super_admin', 'purchasing'])->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching([$invoiceManage->id]));
        Role::whereNotIn('name', ['super_admin', 'purchasing'])->each(fn (Role $role) => $role->permissions()->detach($invoiceManage->id));

        $invoiceReview = Permission::updateOrCreate(['name' => 'invoice.review'], ['label' => 'Review supplier purchase invoices and view inventory quantities for valuation']);
        Role::whereIn('name', ['super_admin', 'finance'])->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching([$invoiceReview->id]));
        Role::whereNotIn('name', ['super_admin', 'finance'])->each(fn (Role $role) => $role->permissions()->detach($invoiceReview->id));

        $valuationView = Permission::updateOrCreate(['name' => 'finance.valuation.view'], ['label' => 'View inventory valuation']);
        Role::whereIn('name', ['super_admin', 'finance'])->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching([$valuationView->id]));
        Role::whereNotIn('name', ['super_admin', 'finance'])->each(fn (Role $role) => $role->permissions()->detach($valuationView->id));

        $invoicePayment = Permission::updateOrCreate(['name' => 'invoice.payment.manage'], ['label' => 'Record supplier invoice payments']);
        Role::whereIn('name', ['super_admin', 'finance'])->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching([$invoicePayment->id]));
        Role::whereNotIn('name', ['super_admin', 'finance'])->each(fn (Role $role) => $role->permissions()->detach($invoicePayment->id));

        $transferManage = Permission::updateOrCreate(['name' => 'transfer.manage'], ['label' => 'Dispatch stock transfers']);
        Role::whereIn('name', ['super_admin', 'staff_gudang'])->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching([$transferManage->id]));
        Role::whereNotIn('name', ['super_admin', 'staff_gudang'])->each(fn (Role $role) => $role->permissions()->detach($transferManage->id));

        $transferApprove = Permission::updateOrCreate(['name' => 'transfer.approve'], ['label' => 'Approve warehouse stock transfers before dispatch']);
        Role::whereIn('name', ['super_admin', 'spvgudang'])->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching([$transferApprove->id]));
        Role::whereNotIn('name', ['super_admin', 'spvgudang'])->each(fn (Role $role) => $role->permissions()->detach($transferApprove->id));

        $transferReceive = Permission::updateOrCreate(['name' => 'transfer.receive'], ['label' => 'Receive stock transfers at outlets']);
        Role::whereIn('name', ['super_admin', 'picoutlet'])->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching([$transferReceive->id]));
        Role::whereNotIn('name', ['super_admin', 'picoutlet'])->each(fn (Role $role) => $role->permissions()->detach($transferReceive->id));

        $transferResolveDiscrepancy = Permission::updateOrCreate(['name' => 'transfer.resolve_discrepancy'], ['label' => 'Resolve stock transfer discrepancies']);
        Role::whereIn('name', ['super_admin', 'purchasing'])->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching([$transferResolveDiscrepancy->id]));
        Role::whereNotIn('name', ['super_admin', 'purchasing'])->each(fn (Role $role) => $role->permissions()->detach($transferResolveDiscrepancy->id));

        $reportsView = Permission::updateOrCreate(['name' => 'reports.view'], ['label' => 'View inventory and operational reports']);
        Role::whereIn('name', ['super_admin', 'staff_gudang', 'spvgudang', 'picoutlet', 'management', 'finance', 'purchasing'])
            ->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching([$reportsView->id]));
        Role::whereNotIn('name', ['super_admin', 'staff_gudang', 'spvgudang', 'picoutlet', 'management', 'finance', 'purchasing'])
            ->each(fn (Role $role) => $role->permissions()->detach($reportsView->id));

        $lowStockView = Permission::updateOrCreate(['name' => 'low_stock.view'], ['label' => 'View low stock alerts and history']);
        Role::whereIn('name', ['super_admin', 'staff_gudang', 'spvgudang', 'picoutlet', 'purchasing'])
            ->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching([$lowStockView->id]));
        Role::whereNotIn('name', ['super_admin', 'staff_gudang', 'spvgudang', 'picoutlet', 'purchasing'])
            ->each(fn (Role $role) => $role->permissions()->detach($lowStockView->id));

        $lowStockManage = Permission::updateOrCreate(['name' => 'low_stock.manage'], ['label' => 'Manage per-location minimum stock thresholds']);
        Role::where('name', 'super_admin')->firstOrFail()->permissions()->syncWithoutDetaching([$lowStockManage->id]);
        Role::where('name', '!=', 'super_admin')->each(fn (Role $role) => $role->permissions()->detach($lowStockManage->id));

        $whatsappManage = Permission::updateOrCreate(['name' => 'whatsapp.manage'], ['label' => 'Configure WhatsApp low stock alerts']);
        Role::where('name', 'super_admin')->firstOrFail()->permissions()->syncWithoutDetaching([$whatsappManage->id]);
        Role::where('name', '!=', 'super_admin')->each(fn (Role $role) => $role->permissions()->detach($whatsappManage->id));

    }

    private function mergeLegacyRole(string $legacyName, string $currentName, bool $keepPermissions): void
    {
        $legacyRole = Role::where('name', $legacyName)->first();
        if (! $legacyRole) return;

        $currentRole = Role::where('name', $currentName)->firstOrFail();
        $currentRole->users()->syncWithoutDetaching($legacyRole->users()->pluck('users.id')->all());

        if ($keepPermissions) {
            $currentRole->permissions()->syncWithoutDetaching($legacyRole->permissions()->pluck('permissions.id')->all());
        }

        $legacyRole->delete();
    }

    private function normalizeLocationScopedUsers(): void
    {
        $scopedRoles = Role::whereIn('name', ['staff_gudang', 'spvgudang', 'picoutlet'])->get()->keyBy('name');
        $scopedRoleIds = $scopedRoles->pluck('id')->all();
        $superAdminId = Role::where('name', 'super_admin')->value('id');

        User::whereHas('roles', fn ($query) => $query->whereIn('roles.id', $scopedRoleIds))
            ->with(['roles', 'location'])
            ->get()
            ->each(function (User $user) use ($scopedRoles, $scopedRoleIds, $superAdminId): void {
                if ($superAdminId && $user->roles->contains('id', (int) $superAdminId)) {
                    $user->roles()->detach($scopedRoleIds);
                    return;
                }

                $locationType = $user->location && ! $user->location->trashed() && $user->location->is_active
                    ? $user->location->type
                    : null;
                $targetRole = $locationType === Location::TYPE_WAREHOUSE
                    ? ($scopedRoles->get('spvgudang') ?? $scopedRoles->get('staff_gudang'))
                    : ($locationType === Location::TYPE_OUTLET ? $scopedRoles->get('picoutlet') : null);

                if (! $targetRole || ! $user->roles->contains('id', (int) $targetRole->id)) {
                    $user->roles()->detach($scopedRoleIds);
                    $user->forceFill(['is_active' => false])->save();
                    return;
                }

                $user->roles()->sync([(int) $targetRole->id]);
            });
    }
}
