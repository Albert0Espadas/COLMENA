
<script setup>
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    offer: Object,
    metrics: Object,
});
</script>

<template>
    <Head :title="offer.title" />

    <div class="min-h-screen bg-gray-100">

        <nav class="border-b bg-white">
            <div class="mx-auto flex max-w-7xl items-center justify-between p-5">

                <Link
                    :href="route('catalog.index')"
                    class="text-2xl font-black text-yellow-600"
                >
                    COLMENA
                </Link>

                <Link
                    v-if="$page.props.auth.user"
                    :href="route('dashboard')"
                >
                    Mi cuenta
                </Link>

                <Link
                    v-else
                    :href="route('login')"
                >
                    Iniciar sesión
                </Link>

            </div>
        </nav>

        <main class="mx-auto max-w-6xl px-4 py-12">

            <Link
                :href="route('catalog.index')"
                class="mb-6 inline-block text-gray-600 hover:underline"
            >
                ← Volver al catálogo
            </Link>

            <div class="grid gap-8 rounded-xl bg-white p-6 shadow md:grid-cols-2">

                <!-- IMAGEN -->
                <div class="flex min-h-72 items-center justify-center rounded-xl bg-gray-200 text-gray-500">
                    Sin imagen
                </div>

                <!-- INFORMACION -->
                <div>

                    <span class="rounded-full bg-green-100 px-3 py-1 text-sm font-bold text-green-800">
                        {{ metrics.discount_percentage }}% de descuento
                    </span>

                    <h1 class="mt-4 text-3xl font-black">
                        {{ offer.title }}
                    </h1>

                    <p class="mt-2 text-gray-500">
                        Vendido por {{ offer.product.supplier.business_name }}
                    </p>

                    <p class="mt-4">
                        {{ offer.product.description }}
                    </p>

                    <div class="mt-6">
                        <p class="text-xl text-gray-400 line-through">
                            ${{ offer.regular_price }}
                        </p>

                        <p class="text-4xl font-black text-green-700">
                            ${{ offer.unit_price }}
                        </p>

                        <p class="mt-2 text-green-700">
                            Ahorras ${{ metrics.savings_per_unit }} por unidad
                        </p>
                    </div>

                    <!-- PROGRESO -->
                    <div class="mt-8">

                        <div class="flex justify-between">
                            <strong>Meta colectiva</strong>

                            <span>
                                {{ metrics.progress_percentage }}%
                            </span>
                        </div>

                        <div class="mt-3 h-4 overflow-hidden rounded-full bg-gray-200">

                            <div
                                class="h-full bg-yellow-500"
                                :style="{
                                    width: Math.min(100, metrics.progress_percentage) + '%'
                                }"
                            />

                        </div>

                        <p class="mt-3">
                            {{ metrics.purchased_quantity }}
                            de {{ offer.min_quantity }} unidades pagadas
                        </p>

                        <p class="mt-2 text-gray-500">
                            {{ metrics.available_quantity }} unidades disponibles
                        </p>

                        <div
                            v-if="metrics.goal_reached"
                            class="mt-3 rounded-lg bg-green-100 p-3 text-green-800"
                        >
                            ¡Meta colectiva alcanzada!
                        </div>

                        <div
                            v-else
                            class="mt-3 rounded-lg bg-yellow-100 p-3"
                        >
                            Faltan {{ metrics.remaining_quantity }}
                            unidades para alcanzar la meta.
                        </div>

                    </div>

                    <p class="mt-6 text-sm text-gray-500">
                        Fecha límite: {{ offer.ends_at }}
                    </p>

                    <!-- PARTICIPACION -->
                    <div class="mt-6">

                        <Link
                            v-if="!$page.props.auth.user"
                            :href="route('login')"
                            class="block rounded-lg bg-yellow-500 px-5 py-3 text-center font-bold"
                        >
                            Inicia sesión para participar
                        </Link>

                        <button
                            v-else-if="$page.props.auth.user.role === 'customer'"
                            disabled
                            class="w-full rounded-lg bg-yellow-500 px-5 py-3 font-bold opacity-60"
                        >
                            Participar — Próximamente
                        </button>

                        <p v-else class="rounded-lg bg-gray-100 p-4 text-sm">
                            Las compras grupales están disponibles para clientes.
                        </p>

                    </div>

                </div>
            </div>
        </main>
    </div>
</template>
