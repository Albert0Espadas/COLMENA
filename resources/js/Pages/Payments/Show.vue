
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    payment: Object,
});

const form = useForm({});

const statuses = {
    pending: 'Pendiente',
    paid: 'Exitoso',
    failed: 'Fallido',
    refunded: 'Reembolsado',
};

// CONFIRMAR PAGO SIMULADO
const confirmPayment = () => {
    if (confirm('¿Deseas confirmar este pago simulado?')) {
        form.patch(route('payments.confirm', props.payment.id));
    }
};

// SIMULAR PAGO FALLIDO
const failPayment = () => {
    form.patch(route('payments.fail', props.payment.id));
};

// REINTENTAR PAGO
const retryPayment = () => {
    form.post(
        route('payments.store', props.payment.participation_id)
    );
};
</script>

<template>
    <Head title="Pago simulado" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold">
                Pasarela de pago COLMENA
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-2xl px-4">

                <Link
                    :href="route('participations.show', payment.participation_id)"
                    class="mb-4 inline-block text-gray-600 hover:underline"
                >
                    ← Volver a mi compra
                </Link>

                <div
                    v-if="$page.props.flash?.error"
                    class="mb-4 rounded-lg bg-red-100 p-4 text-red-800"
                >
                    {{ $page.props.flash.error }}
                </div>

                <div
                    v-if="$page.props.flash?.success"
                    class="mb-4 rounded-lg bg-green-100 p-4 text-green-800"
                >
                    {{ $page.props.flash.success }}
                </div>

                <div class="overflow-hidden rounded-xl bg-white shadow">

                    <div class="bg-yellow-500 p-6 text-center">

                        <h1 class="text-3xl font-black">
                            COLMENA PAY
                        </h1>

                        <p class="mt-2">
                            Entorno de demostración
                        </p>

                    </div>

                    <div class="p-6">

                        <div class="rounded-lg bg-blue-50 p-4 text-sm text-blue-800">
                            Este es un pago simulado. No se realizará
                            ningún cargo bancario ni se solicitarán datos de tarjetas.
                        </div>

                        <!-- RESUMEN -->
                        <div class="mt-6 space-y-3">

                            <p class="text-sm text-gray-500">
                                Referencia de pago #{{ payment.id }}
                            </p>

                            <h2 class="text-xl font-bold">
                                {{ payment.participation.offer.title }}
                            </h2>

                            <p>
                                Cantidad: {{ payment.participation.quantity }}
                            </p>

                            <p>
                                Estado: {{ statuses[payment.status] }}
                            </p>

                            <div class="border-t pt-4 text-center">

                                <p class="text-gray-500">
                                    Importe del pago
                                </p>

                                <p class="mt-2 text-4xl font-black">
                                    ${{ payment.amount }} MXN
                                </p>

                            </div>
                        </div>

                        <!-- ERRORES -->
                        <div class="mt-4 space-y-1">

                            <InputError
                                v-for="(message, field) in form.errors"
                                :key="field"
                                :message="message"
                            />

                        </div>

                        <!-- PAGO PENDIENTE -->
                        <div
                            v-if="
                                payment.status === 'pending'
                                && payment.participation.status === 'pending_payment'
                                && $page.props.auth.user.role === 'customer'
                            "
                            class="mt-6 space-y-3"
                        >

                            <button
                                @click="confirmPayment"
                                :disabled="form.processing"
                                class="w-full rounded-lg bg-green-600 px-5 py-3 font-bold text-white disabled:opacity-50"
                            >
                                Confirmar pago simulado
                            </button>

                            <button
                                @click="failPayment"
                                :disabled="form.processing"
                                class="w-full rounded-lg border border-red-600 px-5 py-3 text-red-600 disabled:opacity-50"
                            >
                                Simular pago fallido
                            </button>

                        </div>

                        <!-- PAGO FALLIDO -->
                        <div
                            v-if="payment.status === 'failed'"
                            class="mt-6"
                        >

                            <div class="rounded-lg bg-red-100 p-4 text-red-800">
                                El pago no fue completado.
                            </div>

                            <button
                                v-if="
                                    payment.participation.status === 'pending_payment'
                                    && $page.props.auth.user.role === 'customer'
                                "
                                @click="retryPayment"
                                :disabled="form.processing"
                                class="mt-4 w-full rounded-lg bg-yellow-500 px-5 py-3 font-bold disabled:opacity-50"
                            >
                                Reintentar pago
                            </button>

                        </div>

                        <!-- PAGO EXITOSO -->
                        <div
                            v-if="payment.status === 'paid'"
                            class="mt-6 rounded-lg bg-green-100 p-5 text-center text-green-800"
                        >
                            <h3 class="text-xl font-bold">
                                ¡Pago exitoso!
                            </h3>

                            <p class="mt-2">
                                Tus unidades forman parte de la compra grupal.
                            </p>
                        </div>

                        <!-- REEMBOLSO -->
                        <div
                            v-if="payment.status === 'refunded'"
                            class="mt-6 rounded-lg bg-purple-100 p-5 text-purple-800"
                        >

                            <p>Este pago fue reembolsado.</p>

                            <Link
                                v-if="payment.refund"
                                :href="route('refunds.show', payment.refund.id)"
                                class="mt-2 inline-block font-bold hover:underline"
                            >
                                Ver reembolso
                            </Link>

                        </div>

                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
