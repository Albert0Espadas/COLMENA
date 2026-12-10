<?php

namespace App\Services;

use App\Models\User;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierService
{
    public function register(User $user, array $data): Supplier
    {
        return DB::transaction(function () use ($user, $data) {

            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            // VALIDAR EL ROL DEL USUARIO
            if (!$user->isCustomer()) {
                throw ValidationException::withMessages([
                    'user' => 'Solo los clientes pueden solicitar ser proveedores.',
                ]);
            }

            // EVITAR SOLICITUDES DUPLICADAS
            if ($user->supplier()->exists()) {
                throw ValidationException::withMessages([
                    'supplier' => 'Ya existe una solicitud de proveedor.',
                ]);
            }

            // REGISTRAR LA SOLICITUD
            $supplier = $user->supplier()->make($data);

            $supplier->status = 'pending';

            $supplier->save();

            return $supplier;
        });
    }

        public function approve(User $admin, Supplier $supplier): Supplier
    {
        return DB::transaction(function () use ($admin, $supplier) {

            // VALIDAR PERMISOS ADMINISTRATIVOS
            if (!$admin->refresh()->isAdmin()) {
                throw ValidationException::withMessages([
                    'admin' => 'No tienes permisos para aprobar proveedores.',
                ]);
            }

            // BLOQUEAR EL REGISTRO DEL USUARIO
            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($supplier->user_id);

            // BLOQUEAR LA SOLICITUD DEL PROVEEDOR
            $supplier = Supplier::query()
                ->lockForUpdate()
                ->findOrFail($supplier->id);

            // VALIDAR EL ESTADO DE LA SOLICITUD
            if (!$supplier->isPending()) {
                throw ValidationException::withMessages([
                    'supplier' => 'La solicitud no está pendiente.',
                ]);
            }

            // VALIDAR EL ROL DEL USUARIO
            if (!$user->isCustomer()) {
                throw ValidationException::withMessages([
                    'user' => 'El usuario debe tener el rol customer.',
                ]);
            }

            // APROBAR LA SOLICITUD
            $supplier->status = 'approved';
            $supplier->reviewed_by = $admin->id;
            $supplier->reviewed_at = now();
            $supplier->rejection_reason = null;

            $supplier->save();

            // ACTUALIZAR EL ROL DEL USUARIO
            $user->role = 'supplier';

            $user->save();

            return $supplier;
        });
    }


        public function reject(
        User $admin,
        Supplier $supplier,
        string $reason
    ): Supplier
    {
        return DB::transaction(function () use ($admin, $supplier, $reason) {

            // VALIDAR PERMISOS ADMINISTRATIVOS
            if (!$admin->refresh()->isAdmin()) {
                throw ValidationException::withMessages([
                    'admin' => 'No tienes permisos para rechazar proveedores.',
                ]);
            }

            // VALIDAR EL MOTIVO DEL RECHAZO
            $reason = trim($reason);

            if ($reason === '') {
                throw ValidationException::withMessages([
                    'reason' => 'El motivo del rechazo es obligatorio.',
                ]);
            }

            // BLOQUEAR EL REGISTRO DEL USUARIO
            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($supplier->user_id);

            // BLOQUEAR LA SOLICITUD DEL PROVEEDOR
            $supplier = Supplier::query()
                ->lockForUpdate()
                ->findOrFail($supplier->id);

            // VALIDAR EL ESTADO DE LA SOLICITUD
            if (!$supplier->isPending()) {
                throw ValidationException::withMessages([
                    'supplier' => 'La solicitud no esta pendiente.',
                ]);
            }

            // VALIDAR EL ROL DEL USUARIO
            if (!$user->isCustomer()) {
                throw ValidationException::withMessages([
                    'user' => 'El usuario debe tener el rol customer.',
                ]);
            }

            // RECHAZAR LA SOLICITUD
            $supplier->status = 'rejected';
            $supplier->reviewed_by = $admin->id;
            $supplier->reviewed_at = now();
            $supplier->rejection_reason = $reason;

            $supplier->save();

            return $supplier;
        });
    }


    public function update(User $user, Product $product, array $data): Product
    {
        return DB::transaction(function () use ($user, $product, $data) {

            // BLOQUEAR EL REGISTRO DEL USUARIO
            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            // VALIDAR EL ROL DEL USUARIO
            if (!$user->isSupplier()) {
                throw ValidationException::withMessages([
                    'user' => 'Solo los proveedores pueden actualizar productos.',
                ]);
            }

            // OBTENER EL PERFIL DEL PROVEEDOR
            $supplier = $user->supplier()
                ->lockForUpdate()
                ->first();

            // VALIDAR QUE EL PROVEEDOR ESTE APROBADO
            if (!$supplier || !$supplier->isApproved()) {
                throw ValidationException::withMessages([
                    'supplier' => 'El proveedor debe estar aprobado.',
                ]);
            }

            // BLOQUEAR EL REGISTRO DEL PRODUCTO
            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($product->id);

            // VALIDAR LA PROPIEDAD DEL PRODUCTO
            if ($product->supplier_id !== $supplier->id) {
                throw ValidationException::withMessages([
                    'product' => 'Este producto no pertenece a tu negocio.',
                ]);
            }

            // VALIDAR EL PRECIO SI SE MODIFICA
            if (array_key_exists('base_price', $data)) {

                $price = (string) $data['base_price'];

                if (
                    !preg_match('/^\d{1,10}(\.\d{1,2})?$/D', $price)
                    || bccomp($price, '0.00', 2) <= 0
                ) {
                    throw ValidationException::withMessages([
                        'base_price' => 'El precio debe ser valido y mayor a cero.',
                    ]);
                }

                $data['base_price'] = $price;
            }

            // ACTUALIZAR LA INFORMACION DEL PRODUCTO
            $product->fill($data);

            $product->save();

            return $product;
        });
    }
}