<?php

namespace App\Services;

use App\Models\User;
use App\Models\Supplier;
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
