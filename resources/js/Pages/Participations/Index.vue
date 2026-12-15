
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    participations: Object,
});

const statuses = {
    pending_payment: 'Pendiente de pago',
    paid: 'Pagada',
    confirmed: 'Confirmada',
    cancelled: 'Cancelada',
    refunded: 'Reembolsada',
};

const colors = {
    pending_payment: 'bg-yellow-100 text-yellow-800',
    paid: 'bg-blue-100 text-blue-800',
    confirmed: 'bg-green-100 text-green-800',
    cancelled: 'bg-red-100 text-red-800',
    refunded: 'bg-purple-100 text-purple-800',
};

const money = (value) =>
    new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
    }).format(value);
</script>

<template>
    <Head title="Mis compras" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold">
                Mis compras grupales
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl px-4">

                <div class="mb-6 flex flex-wrap items-center justify-between gap-4">

                    <div>
                        <h3 class="text-2xl font-bold">
                            Historial de compras
                        </h3>

                        <p class="text-gray-500">
                            Consulta el estado de tus participaciones.
                        </p>
                    </div>

                    <Link
                        :href="route('catalog.index')"
                        class="rounded-lg bg-yellow-500 px-5 py-3 font-bold"
                    >
                        Explorar ofertas
                    </Link>

                </div>

                <!-- PARTICIPACIONES -->
                <div class="space-y-4">

                    <div
                        v-for="participation in participations.data"
                        :key="participation.id"
                        class="rounded-xl bg-white p-6 shadow"
                    >

                        <div class="flex flex-wrap items-center justify-between gap-4">

                            <div>
                                <p class="text-sm text-gray-500">
                                    Compra #{{ participation.id }}
                                </p>

                                <h3 class="mt-2 text-xl font-bold">
                                    {{ participation.offer.title }}
                                </h3>

                                <p class="mt-2 text-gray-600">
                                    Cantidad: {{ participation.quantity }}
                                </p>

                                <p class="text-gray-600">
                                    Precio por unidad:
                                    {{ money(participation.unit_price) }}
                                </p>
                            </div>

                            <div>
                                <span
                                    class="rounded-full px-3 py-1 text-sm font-medium"
                                    :class="colors[participation.status]"
                                >
                                    {{ statuses[participation.status] }}
                                </span>

                                <p class="mt-4 text-2xl font-bold">
                                    {{ money(participation.quantity * participation.unit_price) }}
                                </p>
                            </div>

                        </div>

                        <div class="mt-5 flex flex-wrap gap-3 border-t pt-4">

                            <Link
                                :href="route('participations.show', participation.id)"
                                class="rounded-lg bg-gray-900 px-5 py-2 text-white"
                            >
                                Ver detalles
                            </Link>

                            <Link
                                v-if="participation.payment?.refund"
                                :href="route('refunds.show', participation.payment.refund.id)"
                                class="rounded-lg bg-purple-100 px-5 py-2 text-purple-800"
                            >
                                Ver reembolso
                            </Link>

                        </div>

                    </div>

                </div>

                <!-- SIN COMPRAS -->
                <div
                    v-if="!participations.data.length"
                    class="rounded-xl bg-white p-10 text-center shadow"
                >
                    <h3 class="text-xl font-bold">
                        Todavía no tienes compras
                    </h3>

                    <p class="mt-2 text-gray-500">
                        Explora las ofertas disponibles en COLMENA.
                    </p>
                </div>

                <!-- PAGINACION -->
                <div class="mt-6 flex items-center justify-center gap-4">

                    <Link
                        v-if="participations.prev_page_url"
                        :href="participations.prev_page_url"
                        class="rounded border bg-white px-4 py-2"
                    >
                        Anterior
                    </Link>

                    <span>
                        Página {{ participations.current_page }}
                        de {{ participations.last_page }}
                    </span>

                    <Link
                        v-if="participations.next_page_url"
                        :href="participations.next_page_url"
                        class="rounded border bg-white px-4 py-2"
                    >
                        Siguiente
                    </Link>

                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
