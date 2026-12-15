
<script setup>
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    offers: Object,
});

const money = (value) =>
    new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
    }).format(value);

const discount = (offer) =>
    Math.round(
        (1 - Number(offer.unit_price) /
        Number(offer.regular_price)) * 100
    );

const progress = (offer) =>
    Math.min(
        100,
        Number(offer.purchased_quantity || 0) /
        offer.min_quantity * 100
    );
</script>

<template>
    <Head title="Ofertas COLMENA" />

    <div class="min-h-screen bg-gray-100">

        <!-- NAVEGACION -->
        <nav class="border-b bg-white">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 p-5">

                <Link
                    :href="route('catalog.index')"
                    class="text-2xl font-black text-yellow-600"
                >
                    COLMENA
                </Link>

                <div class="flex gap-4">

                    <Link
                        v-if="$page.props.auth.user"
                        :href="route('dashboard')"
                    >
                        Mi cuenta
                    </Link>

                    <template v-else>

                        <Link :href="route('login')">
                            Iniciar sesión
                        </Link>

                        <Link :href="route('register')">
                            Registrarme
                        </Link>

                    </template>

                </div>
            </div>
        </nav>

        <!-- ENCABEZADO -->
        <section class="bg-yellow-500 py-12 text-center">

            <h1 class="text-4xl font-black">
                Compramos juntos, ahorramos más
            </h1>

            <p class="mt-4">
                Descubre las ofertas grupales disponibles en COLMENA.
            </p>

        </section>

        <!-- CATALOGO -->
        <main class="mx-auto max-w-7xl px-4 py-12">

            <h2 class="mb-6 text-2xl font-bold">
                Ofertas disponibles
            </h2>

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">

                <div
                    v-for="offer in offers.data"
                    :key="offer.id"
                    class="overflow-hidden rounded-xl bg-white shadow"
                >

                    <div class="flex h-48 items-center justify-center bg-gray-200 text-gray-500">
                        Sin imagen
                    </div>

                    <div class="p-6">

                        <div class="flex justify-between">
                            <span class="text-sm text-gray-500">
                                {{ offer.product.category }}
                            </span>

                            <span class="rounded-full bg-green-100 px-3 py-1 text-sm font-bold text-green-800">
                                -{{ discount(offer) }}%
                            </span>
                        </div>

                        <h3 class="mt-4 text-xl font-bold">
                            {{ offer.title }}
                        </h3>

                        <p class="text-sm text-gray-500">
                            {{ offer.product.supplier.business_name }}
                        </p>

                        <p class="mt-4 text-gray-400 line-through">
                            {{ money(offer.regular_price) }}
                        </p>

                        <p class="text-3xl font-bold text-green-700">
                            {{ money(offer.unit_price) }}
                        </p>

                        <div class="mt-5">

                            <div class="flex justify-between text-sm">
                                <span>Meta colectiva</span>

                                <span>
                                    {{ offer.purchased_quantity || 0 }}
                                    / {{ offer.min_quantity }}
                                </span>
                            </div>

                            <div class="mt-2 h-3 overflow-hidden rounded-full bg-gray-200">

                                <div
                                    class="h-full bg-yellow-500"
                                    :style="{ width: progress(offer) + '%' }"
                                />

                            </div>

                        </div>

                        <Link
                            :href="route('catalog.show', offer.id)"
                            class="mt-6 block rounded-lg bg-yellow-500 px-4 py-3 text-center font-bold"
                        >
                            Ver oferta
                        </Link>

                    </div>
                </div>

            </div>

            <div
                v-if="!offers.data.length"
                class="rounded-xl bg-white p-10 text-center shadow"
            >
                <h3 class="text-xl font-bold">
                    No hay ofertas disponibles
                </h3>

                <p class="mt-2 text-gray-500">
                    Próximamente encontrarás nuevas compras grupales.
                </p>
            </div>

            <div class="mt-8 flex items-center justify-center gap-4">

                <Link
                    v-if="offers.prev_page_url"
                    :href="offers.prev_page_url"
                    class="rounded-lg border bg-white px-4 py-2"
                >
                    Anterior
                </Link>

                <span>
                    Página {{ offers.current_page }}
                    de {{ offers.last_page }}
                </span>

                <Link
                    v-if="offers.next_page_url"
                    :href="offers.next_page_url"
                    class="rounded-lg border bg-white px-4 py-2"
                >
                    Siguiente
                </Link>

            </div>

        </main>
    </div>
</template>
