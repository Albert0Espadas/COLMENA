<?php

namespace App\Services;

use App\Models\User;
use App\Models\Supplier;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierService
{
    // REGISTRAR SOLICITUD
    public function register(
        User $user,
        array $data
    ): Supplier
    {
        return DB::transaction(function () use ($user, $data) {

            $user = $this->lockUser($user->id);

            // VALIDAR ROL DEL USUARIO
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

            // REGISTRAR SOLICITUD
            $supplier = $user->supplier()->make($data);

            $supplier->status = 'pending';

            $supplier->save();

            return $supplier;
        });
    }


    // APROBAR PROVEEDOR
    public function approve(
        User $admin,
        Supplier $supplier
    ): Supplier
    {
        return DB::transaction(function () use ($admin, $supplier) {

            $admin = $this->validateAdmin(
                $admin,
                'No tienes permisos para aprobar proveedores.'
            );

            [$user, $supplier] =
                $this->lockSupplierContext($supplier);

            $this->validatePendingSupplier($user, $supplier);

            // APROBAR SOLICITUD
            $supplier->status = 'approved';
            $supplier->reviewed_by = $admin->id;
            $supplier->reviewed_at = now();
            $supplier->rejection_reason = null;

            $supplier->save();

            // ACTUALIZAR ROL DEL USUARIO
            $user->role = 'supplier';

            $user->save();

            return $supplier;
        });
    }


    // RECHAZAR PROVEEDOR
    public function reject(
        User $admin,
        Supplier $supplier,
        string $reason
    ): Supplier
    {
        return DB::transaction(function () use ($admin, $supplier, $reason) {

            $admin = $this->validateAdmin(
                $admin,
                'No tienes permisos para rechazar proveedores.'
            );

            // VALIDAR MOTIVO
            $reason = trim($reason);

            if ($reason === '') {
                throw ValidationException::withMessages([
                    'reason' => 'El motivo del rechazo es obligatorio.',
                ]);
            }

            [$user, $supplier] =
                $this->lockSupplierContext($supplier);

            $this->validatePendingSupplier($user, $supplier);

            // RECHAZAR SOLICITUD
            $supplier->status = 'rejected';
            $supplier->reviewed_by = $admin->id;
            $supplier->reviewed_at = now();
            $supplier->rejection_reason = $reason;

            $supplier->save();

            return $supplier;
        });
    }


    // ACTUALIZAR PRODUCTO
    public function update(
        User $user,
        Product $product,
        array $data
    ): Product
    {
        return DB::transaction(function () use ($user, $product, $data) {

            $user = $this->lockUser($user->id);

            // VALIDAR ROL
            if (!$user->isSupplier()) {
                throw ValidationException::withMessages([
                    'user' => 'Solo los proveedores pueden actualizar productos.',
                ]);
            }

            // BLOQUEAR PROVEEDOR
            $supplier = $user->supplier()
                ->lockForUpdate()
                ->first();

            if (!$supplier || !$supplier->isApproved()) {
                throw ValidationException::withMessages([
                    'supplier' => 'El proveedor debe estar aprobado.',
                ]);
            }

            // BLOQUEAR PRODUCTO
            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($product->id);

            // VALIDAR PROPIEDAD
            if ($product->supplier_id !== $supplier->id) {
                throw ValidationException::withMessages([
                    'product' => 'Este producto no pertenece a tu negocio.',
                ]);
            }

            // VALIDAR PRECIO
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

            // ACTUALIZAR PRODUCTO
            $product->fill($data);

            $product->save();

            return $product;
        });
    }


    // BLOQUEAR USUARIO
    private function lockUser(int $userId): User
    {
        return User::query()
            ->lockForUpdate()
            ->findOrFail($userId);
    }


    // VALIDAR ADMINISTRADOR
    private function validateAdmin(
        User $admin,
        string $message
    ): User
    {
        $admin = User::findOrFail($admin->id);

        if (!$admin->isAdmin()) {
            throw ValidationException::withMessages([
                'admin' => $message,
            ]);
        }

        return $admin;
    }


    // BLOQUEAR USUARIO Y PROVEEDOR
    private function lockSupplierContext(
        Supplier $supplier
    ): array
    {
        $currentSupplier = Supplier::findOrFail(
            $supplier->id
        );

        // BLOQUEAR USUARIO
        $user = $this->lockUser(
            $currentSupplier->user_id
        );

        // BLOQUEAR PROVEEDOR
        $supplier = $user->supplier()
            ->lockForUpdate()
            ->findOrFail($currentSupplier->id);

        return [$user, $supplier];
    }


    // VALIDAR SOLICITUD PENDIENTE
    private function validatePendingSupplier(
        User $user,
        Supplier $supplier
    ): void
    {
        if (!$supplier->isPending()) {
            throw ValidationException::withMessages([
                'supplier' => 'La solicitud no esta pendiente.',
            ]);
        }

        if (!$user->isCustomer()) {
            throw ValidationException::withMessages([
                'user' => 'El usuario debe tener el rol customer.',
            ]);
        }
    }
}