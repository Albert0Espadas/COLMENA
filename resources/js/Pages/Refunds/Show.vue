
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    refund: Object,
});

const reasons = {
    goal_not_reached: 'No se alcanzó la meta colectiva',
    offer_cancelled: 'La oferta fue cancelada',
};

const statuses = {
    pending: 'Pendiente',
    completed: 'Completado',
    failed: 'Fallido',
};

const formatDate = (value) =>
    value
        ? new Date(value).toLocaleString('es-MX')
        : 'Pendiente';
</script>

<template>
    <Head title="Detalles del reembolso" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold">
                Reembolso #{{ refund.id }}
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-3xl px-4">

                <Link
                    :href="route('refunds.index')"
                    class="mb-4 inline-block text-gray-600 hover:underline"
                >
                    ← Volver a mis reembolsos
                </Link>

                <div class="rounded-xl bg-white p-6 shadow">

                    <div class="rounded-xl bg-purple-100 p-6 text-center">

                        <p class="text-purple-800">
                            Importe del reembolso
                        </p>

                        <h1 class="mt-2 text-4xl font-black text-purple-800">
                            ${{ refund.amount }} MXN
                        </h1>

                        <p class="mt-2 font-medium">
                            {{ statuses[refund.status] }}
                        </p>

                    </div>

                    <div class="mt-6 space-y-4">

                        <p>
                            <strong>Oferta:</strong>
                            {{ refund.payment.participation.offer.title }}
                        </p>

                        <p>
                            <strong>Motivo:</strong>
                            {{ reasons[refund.reason] }}
                        </p>

                        <p>
                            <strong>Pago asociado:</strong>
                            #{{ refund.payment_id }}
                        </p>

                        <p>
                            <strong>Participación:</strong>
                            #{{ refund.payment.participation_id }}
                        </p>

                        <p>
                            <strong>Fecha del reembolso:</strong>
                            {{ formatDate(refund.refunded_at) }}
                        </p>

                    </div>

                    <div
                        v-if="refund.status === 'completed'"
                        class="mt-6 rounded-lg bg-green-100 p-4 text-green-800"
                    >
                        El reembolso simulado fue completado correctamente.
                    </div>

                    <div class="mt-6 rounded-lg bg-gray-100 p-4 text-sm text-gray-600">
                        COLMENA utiliza pagos y reembolsos simulados.
                        No se realizan movimientos de dinero real.
                    </div>

                    <Link
                        :href="route('participations.show', refund.payment.participation_id)"
                        class="mt-6 inline-block rounded-lg bg-gray-900 px-5 py-3 text-white"
                    >
                        Ver compra original
                    </Link>

                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

