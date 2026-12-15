
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    offers: Object,
});

const statuses = {
    draft: 'Borrador',
    pending_review: 'Pendiente de revisión',
    published: 'Publicada',
    goal_reached: 'Meta alcanzada',
    completed: 'Completada',
    expired: 'Vencida',
    rejected: 'Rechazada',
    cancelled: 'Cancelada',
};

const formatPrice = (price) =>
    new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
    }).format(price);

const progress = (offer) =>
    Math.min(
        100,
        Number(offer.purchased_quantity || 0) /
        offer.min_quantity * 100
    );
</script>

<template>
    <Head title="Mis ofertas" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold">
                Mis ofertas grupales
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl px-4">

                <div
                    v-if="$page.props.flash?.success"
                    class="mb-4 rounded-lg bg-green-100 p-4 text-green-800"
                >
                    {{ $page.props.flash.success }}
                </div>

                <div class="mb-6 flex flex-wrap items-center justify-between gap-4">

                    <div>
                        <h3 class="text-2xl font-bold">
                            Ofertas de mi negocio
                        </h3>

                        <p class="text-gray-500">
                            Administra tus compras grupales.
                        </p>
                    </div>

                    <Link
                        :href="route('offers.create')"
                        class="rounded-lg bg-yellow-500 px-5 py-3 font-bold"
                    >
                        + Nueva oferta
                    </Link>
                </div>

                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">

                    <div
                        v-for="offer in offers.data"
                        :key="offer.id"
                        class="rounded-xl bg-white p-6 shadow"
                    >

                        <span class="rounded-full bg-gray-100 px-3 py-1 text-sm">
                            {{ statuses[offer.status] }}
                        </span>

                        <h3 class="mt-4 text-xl font-bold">
                            {{ offer.title }}
                        </h3>

                        <p class="text-sm text-gray-500">
                            {{ offer.product?.name }}
                        </p>

                        <div class="mt-4">
                            <p class="text-sm text-gray-400 line-through">
                                {{ formatPrice(offer.regular_price) }}
                            </p>

                            <p class="text-2xl font-bold text-green-700">
                                {{ formatPrice(offer.unit_price) }}
                            </p>
                        </div>

                        <div class="mt-5">

                            <div class="flex justify-between text-sm">
                                <span>Progreso colectivo</span>

                                <span>
                                    {{ offer.purchased_quantity || 0 }}
                                    / {{ offer.min_quantity }}
                                </span>
                            </div>

                            <div class="mt-2 h-3 overflow-hidden rounded-full bg-gray-200">

                                <div
                                    class="h-full rounded-full bg-yellow-500"
                                    :style="{ width: progress(offer) + '%' }"
                                />

                            </div>
                        </div>

                        <div class="mt-5 flex flex-wrap gap-2">

                            <Link
                                :href="route('offers.show', offer.id)"
                                class="flex-1 rounded-lg bg-gray-900 px-4 py-2 text-center text-white"
                            >
                                Ver detalles
                            </Link>

                            <Link
                                v-if="offer.status === 'draft'"
                                :href="route('offers.edit', offer.id)"
                                class="rounded-lg border px-4 py-2"
                            >
                                Editar
                            </Link>

                        </div>

                    </div>

                </div>

                <div
                    v-if="!offers.data.length"
                    class="rounded-xl bg-white p-10 text-center shadow"
                >
                    Todavía no tienes ofertas grupales.
                </div>

                <!-- PAGINACION -->
                <div class="mt-6 flex items-center justify-center gap-4">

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

            </div>
        </div>
    </AuthenticatedLayout>
</template>
