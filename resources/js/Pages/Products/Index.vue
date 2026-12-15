
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    products: Object,
});

const form = useForm({});

const units = {
    piece: 'Pieza',
    kg: 'Kilogramo',
    liter: 'Litro',
    box: 'Caja',
    package: 'Paquete',
};

// FORMATEAR PRECIO
const formatPrice = (price) => {
    return new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
    }).format(price);
};

// ACTIVAR PRODUCTO
const activate = (product) => {
    form.clearErrors();

    if (confirm('¿Deseas activar este producto?')) {
        form.patch(route('products.activate', product.id), {
            preserveScroll: true,
        });
    }
};

// DESACTIVAR PRODUCTO
const deactivate = (product) => {
    form.clearErrors();

    if (confirm('¿Deseas desactivar este producto?')) {
        form.patch(route('products.deactivate', product.id), {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head title="Mis productos" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-gray-800">
                Mis productos
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl px-4">

                <!-- MENSAJE DE EXITO -->
                <div
                    v-if="$page.props.flash?.success"
                    class="mb-4 rounded-lg bg-green-100 p-4 text-green-800"
                >
                    {{ $page.props.flash.success }}
                </div>

                <!-- ERRORES -->
                <InputError :message="form.errors.product" />
                <InputError :message="form.errors.supplier" />
                <InputError :message="form.errors.user" />

                <!-- ENCABEZADO -->
                <div class="mb-6 flex flex-wrap items-center justify-between gap-4">

                    <div>
                        <h3 class="text-2xl font-bold">
                            Catálogo de productos
                        </h3>

                        <p class="text-gray-500">
                            Administra los productos de tu negocio.
                        </p>
                    </div>

                    <Link
                        :href="route('products.create')"
                        class="rounded-lg bg-yellow-500 px-5 py-3 font-bold text-black hover:bg-yellow-600"
                    >
                        + Nuevo producto
                    </Link>

                </div>

                <!-- PRODUCTOS -->
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">

                    <div
                        v-for="product in products.data"
                        :key="product.id"
                        class="overflow-hidden rounded-xl bg-white shadow"
                    >

                        <div class="flex h-40 items-center justify-center bg-gray-100 text-gray-400">
                            Sin imagen
                        </div>

                        <div class="p-5">

                            <div class="flex items-center justify-between gap-2">

                                <span class="text-sm text-gray-500">
                                    {{ product.category }}
                                </span>

                                <span
                                    class="rounded-full px-3 py-1 text-xs font-semibold"
                                    :class="product.is_active
                                        ? 'bg-green-100 text-green-800'
                                        : 'bg-red-100 text-red-800'"
                                >
                                    {{ product.is_active ? 'Activo' : 'Inactivo' }}
                                </span>

                            </div>

                            <h3 class="mt-3 text-xl font-bold">
                                {{ product.name }}
                            </h3>

                            <p class="mt-2 break-words text-sm text-gray-500">
                                {{ product.description }}
                            </p>

                            <div class="mt-4">
                                <p class="text-2xl font-bold">
                                    {{ formatPrice(product.base_price) }}
                                </p>

                                <p class="text-sm text-gray-500">
                                    Por {{ units[product.unit] || product.unit }}
                                </p>
                            </div>

                            <!-- ACCIONES -->
                            <div class="mt-5 flex flex-wrap gap-2 border-t pt-4">

                                <Link
                                    :href="route('products.edit', product.id)"
                                    class="flex-1 rounded-lg bg-gray-900 px-4 py-2 text-center text-sm font-medium text-white"
                                >
                                    Editar
                                </Link>

                                <button
                                    v-if="product.is_active"
                                    @click="deactivate(product)"
                                    :disabled="form.processing"
                                    class="flex-1 rounded-lg bg-red-100 px-4 py-2 text-sm font-medium text-red-700 disabled:opacity-50"
                                >
                                    Desactivar
                                </button>

                                <button
                                    v-else
                                    @click="activate(product)"
                                    :disabled="form.processing"
                                    class="flex-1 rounded-lg bg-green-100 px-4 py-2 text-sm font-medium text-green-700 disabled:opacity-50"
                                >
                                    Activar
                                </button>

                            </div>

                        </div>
                    </div>
                </div>

                <!-- SIN PRODUCTOS -->
                <div
                    v-if="products.data.length === 0"
                    class="rounded-xl bg-white p-10 text-center shadow"
                >
                    <h3 class="text-xl font-bold">
                        Aún no tienes productos
                    </h3>

                    <p class="mt-2 text-gray-500">
                        Registra tu primer producto para comenzar.
                    </p>

                    <Link
                        :href="route('products.create')"
                        class="mt-5 inline-block rounded-lg bg-yellow-500 px-5 py-3 font-bold"
                    >
                        Registrar producto
                    </Link>
                </div>

                <!-- PAGINACION -->
                <div
                    v-if="products.last_page > 1"
                    class="mt-6 flex flex-wrap items-center justify-center gap-3"
                >
                    <Link
                        v-if="products.prev_page_url"
                        :href="products.prev_page_url"
                        class="rounded-lg border bg-white px-4 py-2"
                    >
                        Anterior
                    </Link>

                    <span class="text-sm text-gray-600">
                        Página {{ products.current_page }}
                        de {{ products.last_page }}
                    </span>

                    <Link
                        v-if="products.next_page_url"
                        :href="products.next_page_url"
                        class="rounded-lg border bg-white px-4 py-2"
                    >
                        Siguiente
                    </Link>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
