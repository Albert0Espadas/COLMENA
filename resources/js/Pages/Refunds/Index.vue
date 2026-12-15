
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    refunds: Object,
});

const reasons = {
    goal_not_reached: 'Meta colectiva no alcanzada',
    offer_cancelled: 'Oferta cancelada',
};

const statuses = {
    pending: 'Pendiente',
    completed: 'Completado',
    failed: 'Fallido',
};
</script>

<template>
    <Head title="Mis reembolsos" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold">
                Mis reembolsos
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl px-4">

                <h3 class="mb-6 text-2xl font-bold">
                    Historial de reembolsos
                </h3>

                <div class="space-y-4">

                    <div
                        v-for="refund in refunds.data"
                        :key="refund.id"
                        class="rounded-xl bg-white p-6 shadow"
                    >

                        <div class="flex flex-wrap items-center justify-between gap-4">

                            <div>
                                <p class="text-sm text-gray-500">
                                    Reembolso #{{ refund.id }}
                                </p>

                                <h3 class="mt-2 text-xl font-bold">
                                    {{ refund.payment.participation.offer.title }}
                                </h3>

                                <p class="mt-2 text-gray-600">
                                    {{ reasons[refund.reason] }}
                                </p>

                                <p class="mt-1 text-sm">
                                    Estado: {{ statuses[refund.status] }}
                                </p>
                            </div>

                            <div class="text-right">

                                <p class="text-2xl font-bold text-purple-700">
                                    ${{ refund.amount }}
                                </p>

                                <Link
                                    :href="route('refunds.show', refund.id)"
                                    class="mt-3 inline-block rounded-lg bg-gray-900 px-4 py-2 text-white"
                                >
                                    Ver detalles
                                </Link>

                            </div>

                        </div>
                    </div>

                </div>

                <!-- SIN REEMBOLSOS -->
                <div
                    v-if="!refunds.data.length"
                    class="rounded-xl bg-white p-10 text-center shadow"
                >
                    <h3 class="text-xl font-bold">
                        No tienes reembolsos registrados
                    </h3>

                    <p class="mt-2 text-gray-500">
                        Aquí aparecerán los reembolsos de tus compras grupales.
                    </p>
                </div>

                <!-- PAGINACION -->
                <div class="mt-6 flex items-center justify-center gap-4">

                    <Link
                        v-if="refunds.prev_page_url"
                        :href="refunds.prev_page_url"
                        class="rounded border bg-white px-4 py-2"
                    >
                        Anterior
                    </Link>

                    <span>
                        Página {{ refunds.current_page }}
                        de {{ refunds.last_page }}
                    </span>

                    <Link
                        v-if="refunds.next_page_url"
                        :href="refunds.next_page_url"
                        class="rounded border bg-white px-4 py-2"
                    >
                        Siguiente
                    </Link>

                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
