<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use App\Models\Location;
use App\Models\Role;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermissionTo('users.manage') ?? false;
    }

    public function rules(): array
    {
        $roleNames = Role::whereIn('id', array_map('intval', (array) $this->input('role_ids', [])))->pluck('name');
        $normalizedRoleNames = $roleNames->map(fn (string $name) => strtolower(str_replace(['_', '-', ' '], '', $name)));
        $locationType = $normalizedRoleNames->contains('picoutlet')
            ? Location::TYPE_OUTLET
            : (($normalizedRoleNames->contains('spvgudang') || $normalizedRoleNames->contains('picgudang') || $normalizedRoleNames->contains('picwarehouse') || $normalizedRoleNames->contains('staffgudang')) ? Location::TYPE_WAREHOUSE : null);
        $locationExists = Rule::exists('locations', 'id');
        $locationExists = $locationType
            ? $locationExists->where('type', $locationType)
            : $locationExists->whereIn('type', [Location::TYPE_OUTLET, Location::TYPE_WAREHOUSE]);
        $locationExists->where('is_active', true)->whereNull('deleted_at');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
            'role_ids' => ['required', 'array', 'min:1'],
            'role_ids.*' => ['required', 'integer', 'distinct', Rule::exists('roles', 'id')],
            'location_id' => ['nullable', 'integer', $locationExists],
            'whatsapp_phone' => ['nullable', 'string', 'max:24', 'regex:/^\+?[0-9][0-9\s().-]{7,22}$/'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $roleNames = Role::whereIn('id', array_map('intval', (array) $this->input('role_ids', [])))->pluck('name');
            $normalizedRoleNames = $roleNames->map(fn (string $name) => strtolower(str_replace(['_', '-', ' '], '', $name)));
            $isOutletPic = $normalizedRoleNames->contains('picoutlet');
            $isWarehouseSupervisor = $normalizedRoleNames->contains('spvgudang') || $normalizedRoleNames->contains('picgudang') || $normalizedRoleNames->contains('picwarehouse');
            $isWarehouseStaff = $normalizedRoleNames->contains('staffgudang');
            if (($isOutletPic || $isWarehouseSupervisor || $isWarehouseStaff) && $roleNames->count() > 1) {
                $validator->errors()->add('role_ids', 'Role operasional berscope lokasi harus menjadi satu-satunya role agar pembatasan akses tetap berlaku.');
            }
            if (($isOutletPic || $isWarehouseSupervisor || $isWarehouseStaff) && ! $this->filled('location_id')) {
                $locationLabel = ($isWarehouseSupervisor || $isWarehouseStaff) ? 'gudang' : 'outlet';
                $validator->errors()->add('location_id', 'Pilih '.$locationLabel.' untuk akun operasional.');
            }
            if (! $isOutletPic && ! $isWarehouseSupervisor && ! $isWarehouseStaff && $this->filled('location_id')) {
                $validator->errors()->add('location_id', 'Penempatan lokasi hanya berlaku untuk Staff Gudang, PIC Outlet, atau SPV Gudang.');
            }
            if ($this->filled('location_id') && ($isOutletPic || $isWarehouseSupervisor || $isWarehouseStaff)) {
                $expectedType = ($isWarehouseSupervisor || $isWarehouseStaff) ? 'warehouse' : 'outlet';
                if (\App\Models\Location::whereKey($this->input('location_id'))->value('type') !== $expectedType) {
                    $validator->errors()->add('location_id', $expectedType === 'warehouse' ? 'Staff/SPV Gudang harus ditempatkan pada lokasi Gudang.' : 'PIC Outlet harus ditempatkan pada lokasi Outlet.');
                }
            }
            if ($this->filled('whatsapp_phone') && ! preg_match('/^[1-9][0-9]{7,14}$/', preg_replace('/\D+/', '', $this->input('whatsapp_phone')))) {
                $validator->errors()->add('whatsapp_phone', 'Gunakan nomor internasional 8–15 digit, misalnya 6281234567890.');
            }
        }];
    }
}
