
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-gray-800">
                COLMENA
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl px-4">

                <!-- BIENVENIDA -->
                <div class="mb-6 rounded-xl bg-white p-6 shadow">

                    <h1 class="text-3xl font-bold">
                        Bienvenido, {{ $page.props.auth.user.name }}
                    </h1>

                    <p class="mt-2 text-gray-500">
                        Compramos juntos, ahorramos más.
                    </p>

                </div>

                <!-- CLIENTE -->
                <div
                    v-if="$page.props.auth.user.role === 'customer'"
                    class="rounded-xl bg-white p-6 shadow"
                >

                    <h2 class="text-xl font-bold">
                        Panel del cliente
                    </h2>

                    <p class="mb-5 mt-2 text-gray-500">
                        Participa en compras grupales y ahorra con COLMENA.
                    </p>

                    <div class="flex flex-wrap gap-3">

                        <Link
                            :href="route('catalog.index')"
                            class="rounded-lg bg-yellow-500 px-5 py-3 font-bold hover:bg-yellow-600"
                        >
                            Explorar ofertas
                        </Link>

                        <Link
                            :href="route('participations.index')"
                            class="rounded-lg bg-gray-900 px-5 py-3 font-bold text-white"
                        >
                            Mis compras
                        </Link>

                        <Link
                            :href="route('refunds.index')"
                            class="rounded-lg bg-gray-900 px-5 py-3 font-bold text-white"
                        >
                            Mis reembolsos
                        </Link>

                        <Link
                            :href="route('supplier.index')"
                            class="rounded-lg border px-5 py-3 font-bold"
                        >
                            Solicitud de proveedor
                        </Link>

                    </div>
                </div>

                <!-- PROVEEDOR -->
                <div
                    v-if="$page.props.auth.user.role === 'supplier'"
                    class="rounded-xl bg-white p-6 shadow"
                >

                    <h2 class="text-xl font-bold">
                        Panel del proveedor
                    </h2>

                    <p class="mb-5 mt-2 text-gray-500">
                        Administra tu negocio, productos y ofertas grupales.
                    </p>

                    <div class="flex flex-wrap gap-3">

                        <Link
                            :href="route('supplier.index')"
                            class="rounded-lg bg-yellow-500 px-5 py-3 font-bold"
                        >
                            Mi negocio
                        </Link>

                        <Link
                            :href="route('products.index')"
                            class="rounded-lg bg-gray-900 px-5 py-3 font-bold text-white"
                        >
                            Mis productos
                        </Link>

                        <Link
                            :href="route('offers.index')"
                            class="rounded-lg bg-gray-900 px-5 py-3 font-bold text-white"
                        >
                            Mis ofertas
                        </Link>

                        <Link
                            :href="route('catalog.index')"
                            class="rounded-lg border px-5 py-3 font-bold"
                        >
                            Ver catálogo
                        </Link>

                        <Link
                            :href="route('participations.index')"
                            class="rounded-lg border px-5 py-3 font-bold"
                        >
                            Historial de compras
                        </Link>

                        <Link
                            :href="route('refunds.index')"
                            class="rounded-lg border px-5 py-3 font-bold"
                        >
                            Mis reembolsos
                        </Link>

                    </div>
                </div>

                <!-- ADMINISTRADOR -->
                <div
                    v-if="$page.props.auth.user.role === 'admin'"
                    class="rounded-xl bg-white p-6 shadow"
                >

                    <h2 class="text-xl font-bold">
                        Panel del administrador
                    </h2>

                    <p class="mb-5 mt-2 text-gray-500">
                        Supervisa las operaciones de COLMENA.
                    </p>

                    <div class="flex flex-wrap gap-3">

                        <Link
                            :href="route('admin.suppliers.index')"
                            class="rounded-lg bg-gray-900 px-5 py-3 font-bold text-white"
                        >
                            Administrar proveedores
                        </Link>

                        <Link
                            :href="route('admin.offers.index')"
                            class="rounded-lg bg-yellow-500 px-5 py-3 font-bold"
                        >
                            Administrar ofertas
                        </Link>

                        <Link
                            :href="route('catalog.index')"
                            class="rounded-lg border px-5 py-3 font-bold"
                        >
                            Ver catálogo
                        </Link>

                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
