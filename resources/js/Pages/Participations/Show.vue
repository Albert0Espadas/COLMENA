
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    participation: Object,
    total_amount: String,
});

const paymentForm = useForm({});
const cancelForm = useForm({});

const statuses = {
    pending_payment: 'Pendiente de pago',
    paid: 'Pagada',
    confirmed: 'Confirmada',
    cancelled: 'Cancelada',
    refunded: 'Reembolsada',
};

const paymentStatuses = {
    pending: 'Pendiente',
    paid: 'Exitoso',
    failed: 'Fallido',
    refunded: 'Reembolsado',
};

// GENERAR O REINTENTAR PAGO
const pay = () => {
    paymentForm.post(
        route('payments.store', props.participation.id)
    );
};

// CANCELAR PARTICIPACION
const cancel = () => {
    if (confirm('¿Deseas cancelar esta participación?')) {
        cancelForm.patch(
            route('participations.cancel', props.participation.id)
        );
    }
};
</script>

<template>
    <Head title="Detalles de compra" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold">
                Compra #{{ participation.id }}
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-4xl px-4">

                <Link
                    :href="route('participations.index')"
                    class="mb-4 inline-block text-gray-600 hover:underline"
                >
                    ← Volver a mis compras
                </Link>

                <div
                    v-if="$page.props.flash?.success"
                    class="mb-4 rounded-lg bg-green-100 p-4 text-green-800"
                >
                    {{ $page.props.flash.success }}
                </div>

                <div class="rounded-xl bg-white p-6 shadow">

                    <span class="rounded-full bg-gray-100 px-3 py-1 text-sm">
                        {{ statuses[participation.status] }}
                    </span>

                    <h3 class="mt-4 text-3xl font-bold">
                        {{ participation.offer.title }}
                    </h3>

                    <p class="mt-2 text-gray-500">
                        {{ participation.offer.product.name }}
                    </p>

                    <!-- RESUMEN -->
                    <div class="mt-6 space-y-4 rounded-xl bg-gray-100 p-5">

                        <div class="flex justify-between">
                            <span>Cantidad</span>
                            <strong>{{ participation.quantity }} unidades</strong>
                        </div>

                        <div class="flex justify-between">
                            <span>Precio por unidad</span>
                            <strong>${{ participation.unit_price }}</strong>
                        </div>

                        <div class="flex justify-between border-t pt-4 text-xl">
                            <strong>Importe total</strong>
                            <strong>${{ total_amount }}</strong>
                        </div>

                    </div>

                    <!-- ESTADO DEL PAGO -->
                    <div
                        v-if="participation.payment"
                        class="mt-6 rounded-lg border p-4"
                    >
                        <h3 class="mb-2 font-bold">
                            Información del pago
                        </h3>

                        <p>
                            Estado:
                            {{ paymentStatuses[participation.payment.status] }}
                        </p>

                        <p>
                            Importe: ${{ participation.payment.amount }}
                        </p>

                        <Link
                            :href="route('payments.show', participation.payment.id)"
                            class="mt-2 inline-block text-blue-600 hover:underline"
                        >
                            Consultar pago
                        </Link>
                    </div>

                    <!-- MENSAJES SEGUN ESTADO -->
                    <div
                        v-if="participation.status === 'pending_payment'"
                        class="mt-6 rounded-lg bg-yellow-100 p-4"
                    >
                        Tu participación está pendiente de pago.
                        Las unidades no se reservan hasta confirmar el pago.
                    </div>

                    <div
                        v-if="participation.status === 'paid'"
                        class="mt-6 rounded-lg bg-blue-100 p-4 text-blue-800"
                    >
                        Tu pago fue exitoso. Espera el cierre de la oferta
                        para conocer el resultado definitivo de la compra grupal.
                    </div>

                    <div
                        v-if="participation.status === 'confirmed'"
                        class="mt-6 rounded-lg bg-green-100 p-4 text-green-800"
                    >
                        ¡Compra grupal completada! Tu participación está confirmada.
                    </div>

                    <div
                        v-if="participation.status === 'cancelled'"
                        class="mt-6 rounded-lg bg-red-100 p-4 text-red-800"
                    >
                        Esta participación fue cancelada.
                    </div>

                    <div
                        v-if="participation.status === 'refunded'"
                        class="mt-6 rounded-lg bg-purple-100 p-4 text-purple-800"
                    >
                        El importe de tu compra fue reembolsado de forma simulada.
                    </div>

                    <!-- ERRORES -->
                    <div class="mt-4 space-y-1">

                        <InputError
                            v-for="(message, field) in paymentForm.errors"
                            :key="'payment-' + field"
                            :message="message"
                        />

                        <InputError
                            v-for="(message, field) in cancelForm.errors"
                            :key="'cancel-' + field"
                            :message="message"
                        />

                    </div>

                    <!-- ACCIONES -->
                    <div
                        v-if="
                            participation.status === 'pending_payment'
                            && $page.props.auth.user.role === 'customer'
                        "
                        class="mt-6 flex flex-wrap gap-3"
                    >

                        <button
                            @click="pay"
                            :disabled="paymentForm.processing || cancelForm.processing"
                            class="rounded-lg bg-yellow-500 px-5 py-3 font-bold disabled:opacity-50"
                        >
                            {{ participation.payment?.status === 'failed'
                                ? 'Reintentar pago'
                                : 'Continuar al pago' }}
                        </button>

                        <button
                            @click="cancel"
                            :disabled="cancelForm.processing || paymentForm.processing"
                            class="rounded-lg bg-red-100 px-5 py-3 text-red-700 disabled:opacity-50"
                        >
                            Cancelar participación
                        </button>

                    </div>

                    <Link
                        v-if="participation.payment?.refund"
                        :href="route('refunds.show', participation.payment.refund.id)"
                        class="mt-6 inline-block rounded-lg bg-purple-600 px-5 py-3 text-white"
                    >
                        Consultar reembolso
                    </Link>

                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
