<?php

namespace App\Services;

use App\Models\User;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductService
{
    // CREAR PRODUCTO
    public function create(User $user, array $data): Product
    {
        return DB::transaction(function () use ($user, $data) {

            $supplier = $this->getApprovedSupplier($user);

            $price = $this->validatePrice($data['base_price'] ?? null);

            $product = $supplier->products()->make($data);

            $product->base_price = $price;
            $product->unit = $data['unit'] ?? 'piece';
            $product->is_active = true;

            $product->save();

            return $product;
        });
    }

    // ACTUALIZAR PRODUCTO
    public function update(User $user, Product $product, array $data): Product
    {
        return DB::transaction(function () use ($user, $product, $data) {

            $supplier = $this->getApprovedSupplier($user);

            $product = $this->getOwnedProduct($supplier, $product);

            if (array_key_exists('base_price', $data)) {
                $data['base_price'] = $this->validatePrice(
                    $data['base_price']
                );
            }

            $product->fill($data);

            $product->save();

            return $product;
        });
    }

    // ACTIVAR PRODUCTO
    public function activate(User $user, Product $product): Product
    {
        return DB::transaction(function () use ($user, $product) {

            $supplier = $this->getApprovedSupplier($user);

            $product = $this->getOwnedProduct($supplier, $product);

            if ($product->isActive()) {
                return $product;
            }

            $product->is_active = true;

            $product->save();

            return $product;
        });
    }

    // DESACTIVAR PRODUCTO
    public function deactivate(User $user, Product $product): Product
    {
        return DB::transaction(function () use ($user, $product) {

            $supplier = $this->getApprovedSupplier($user);

            $product = $this->getOwnedProduct($supplier, $product);

            if (!$product->isActive()) {
                return $product;
            }

            // VERIFICAR OFERTAS EN PROCESO
            $hasActiveOffers = $product->groupOffers()
                ->whereIn('status', [
                    'pending_review',
                    'published',
                    'goal_reached',
                ])
                ->exists();

            if ($hasActiveOffers) {
                throw ValidationException::withMessages([
                    'product' => 'No puedes desactivar un producto con ofertas en proceso.',
                ]);
            }

            $product->is_active = false;

            $product->save();

            return $product;
        });
    }

    // OBTENER Y VALIDAR PROVEEDOR APROBADO
    private function getApprovedSupplier(User $user): Supplier
    {
        $user = User::query()
            ->lockForUpdate()
            ->findOrFail($user->id);

        if (!$user->isSupplier()) {
            throw ValidationException::withMessages([
                'user' => 'Solo los proveedores pueden gestionar productos.',
            ]);
        }

        $supplier = $user->supplier()
            ->lockForUpdate()
            ->first();

        if (!$supplier || !$supplier->isApproved()) {
            throw ValidationException::withMessages([
                'supplier' => 'El proveedor debe estar aprobado.',
            ]);
        }

        return $supplier;
    }

    // OBTENER Y VALIDAR PROPIEDAD DEL PRODUCTO
    private function getOwnedProduct(
        Supplier $supplier,
        Product $product
    ): Product
    {
        $product = Product::query()
            ->lockForUpdate()
            ->findOrFail($product->id);

        if ($product->supplier_id !== $supplier->id) {
            throw ValidationException::withMessages([
                'product' => 'Este producto no pertenece a tu negocio.',
            ]);
        }

        return $product;
    }

    // VALIDAR PRECIO DEL PRODUCTO
    private function validatePrice(mixed $value): string
    {
        if (!is_string($value) && !is_int($value)) {
            throw ValidationException::withMessages([
                'base_price' => 'El precio debe ser valido y mayor a cero.',
            ]);
        }

        $price = (string) $value;

        if (
            !preg_match('/^\d{1,10}(\.\d{1,2})?$/D', $price)
            || bccomp($price, '0.00', 2) <= 0
        ) {
            throw ValidationException::withMessages([
                'base_price' => 'El precio debe ser valido y mayor a cero.',
            ]);
        }

        return $price;
    }
}