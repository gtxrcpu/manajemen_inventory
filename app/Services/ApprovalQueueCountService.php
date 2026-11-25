<?php

namespace App\Services;

use App\Models\PurchaseRequest;
use App\Models\Location;
use App\Models\StockIn;
use App\Models\StockOpname;
use App\Models\StockTransfer;
use App\Models\StockTransferRequest;
use App\Models\User;

class ApprovalQueueCountService
{
    /** Count only documents awaiting a decision this user can make in their assigned scope. */
    public function forUser(User $user): int
    {
        $count = 0;
        $isSuperAdmin = $user->hasRole('super_admin');
        $isWarehouseSupervisor = $user->hasRole('spvgudang');
        $isOutletPic = $user->hasRole('picoutlet');
        $warehouseLocationIds = $isWarehouseSupervisor ? $user->assignedWarehouseLocationIds() : [];
        $outletLocationIds = $isOutletPic ? $user->assignedOutletLocationIds() : [];

        if ($user->hasPermissionTo('stock-in.approve')) {
            $query = StockIn::query()->where('status', 'pending_approval');
            if ($isOutletPic) {
                $query->whereIn('location_id', $outletLocationIds)->whereNull('purchase_order_id');
            }
            if ($isWarehouseSupervisor) {
                $query->whereIn('location_id', $warehouseLocationIds)->whereNotNull('purchase_order_id');
            }
            $count += $query->count();
        }

        if ($user->hasPermissionTo('transfer.approve')) {
            $query = StockTransfer::query()->where('status', 'pending_approval');
            if ($isWarehouseSupervisor) $query->whereIn('source_location_id', $warehouseLocationIds);
            $count += $query->count();
        }

        // Only new outlet requests are waiting for SPV approval. Requests already
        // forwarded to Purchasing are visible for tracking but have been decided.
        if ($user->hasPermissionTo('transfer.approve') && $isWarehouseSupervisor) {
            $count += StockTransferRequest::query()->where('status', 'pending')->count();
        }

        $canReviewOpnames = $user->hasPermissionTo('opname.approve')
            && ($isSuperAdmin || $user->hasRole('management') || $user->hasRole('finance') || $isWarehouseSupervisor);
        if ($canReviewOpnames) {
            $query = StockOpname::query()->where('status', 'pending_approval');
            if ($isWarehouseSupervisor || $isOutletPic) {
                $opnameLocationIds = $isWarehouseSupervisor ? $warehouseLocationIds : $outletLocationIds;
                $query->whereIn('location_id', $opnameLocationIds);
            }
            if ($user->hasRole('finance') && ! $isSuperAdmin && ! $user->hasRole('management')) {
                $query->whereHas('location', fn ($locations) => $locations->where('type', Location::TYPE_OUTLET));
            }
            $count += $query->count();
        }

        if ($user->hasPermissionTo('purchase-request.approve')) {
            $count += PurchaseRequest::query()->where('status', 'pending_approval')->count();
        }

        return $count;
    }
}
