
<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';

const props = defineProps({
    offer: Object,
    metrics: Object,
});

const form = useForm({
    quantity: 1,
});

const total = computed(() =>
    Number(props.offer.unit_price) * Number(form.quantity)
);

const savings = computed(() =>
    Number(props.metrics.savings_per_unit) * Number(form.quantity)
);

const money = (value) =>
    new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
    }).format(value);

const validQuantity = computed(() =>
    Number.isInteger(Number(form.quantity))
    && Number(form.quantity) >= 1
    && Number(form.quantity) <= props.metrics.available_quantity
);

// REGISTRAR PARTICIPACION
const participate = () => {
    if (!validQuantity.value) {
        return;
    }

    form.post(
        route('participations.store', props.offer.id)
    );
};

const formatDate = (value) =>
    new Date(value).toLocaleString('es-MX');
</script>

<template>
    <Head :title="offer.title" />

    <div class="min-h-screen bg-gray-100">

        <!-- NAVEGACION -->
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

                    <!-- PRECIOS -->
                    <div class="mt-6">

                        <p class="text-xl text-gray-400 line-through">
                            {{ money(offer.regular_price) }}
                        </p>

                        <p class="text-4xl font-black text-green-700">
                            {{ money(offer.unit_price) }}
                        </p>

                        <p class="mt-2 text-green-700">
                            Ahorras {{ money(metrics.savings_per_unit) }}
                            por unidad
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
                                class="h-full rounded-full"
                                :class="metrics.goal_reached
                                    ? 'bg-green-600'
                                    : 'bg-yellow-500'"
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
                        Fecha límite: {{ formatDate(offer.ends_at) }}
                    </p>

                    <!-- FORMULARIO DE PARTICIPACION -->
                    <div class="mt-6 border-t pt-6">

                        <Link
                            v-if="!$page.props.auth.user"
                            :href="route('login')"
                            class="block rounded-lg bg-yellow-500 px-5 py-3 text-center font-bold"
                        >
                            Inicia sesión para participar
                        </Link>

                        <form
                            v-else-if="
                                $page.props.auth.user.role === 'customer'
                                && metrics.available_quantity > 0
                            "
                            @submit.prevent="participate"
                        >

                            <label class="font-medium">
                                Cantidad de unidades
                            </label>

                            <div class="mt-3 flex items-center gap-3">

                                <button
                                    type="button"
                                    @click="form.quantity = Number(form.quantity) - 1"
                                    :disabled="Number(form.quantity) <= 1"
                                    class="rounded-lg border px-4 py-2 text-xl disabled:opacity-40"
                                >
                                    −
                                </button>

                                <input
                                    v-model.number="form.quantity"
                                    type="number"
                                    min="1"
                                    :max="metrics.available_quantity"
                                    step="1"
                                    required
                                    class="w-24 rounded-lg border-gray-300 text-center"
                                />

                                <button
                                    type="button"
                                    @click="form.quantity = Number(form.quantity) + 1"
                                    :disabled="Number(form.quantity) >= metrics.available_quantity"
                                    class="rounded-lg border px-4 py-2 text-xl disabled:opacity-40"
                                >
                                    +
                                </button>

                            </div>

                            <!-- RESUMEN -->
                            <div class="mt-5 space-y-3 rounded-lg bg-gray-100 p-4">

                                <div class="flex justify-between">
                                    <span>Precio por unidad</span>
                                    <span>{{ money(offer.unit_price) }}</span>
                                </div>

                                <div class="flex justify-between text-green-700">
                                    <span>Ahorro total</span>
                                    <strong>{{ money(savings) }}</strong>
                                </div>

                                <div class="flex justify-between border-t pt-3 text-xl font-bold">
                                    <span>Total</span>
                                    <span>{{ money(total) }}</span>
                                </div>

                            </div>

                            <div class="mt-3 space-y-1">

                                <InputError
                                    v-for="(message, field) in form.errors"
                                    :key="field"
                                    :message="message"
                                />

                            </div>

                            <button
                                type="submit"
                                :disabled="form.processing || !validQuantity"
                                class="mt-5 w-full rounded-lg bg-yellow-500 px-5 py-3 font-bold hover:bg-yellow-600 disabled:opacity-50"
                            >
                                {{ form.processing
                                    ? 'Registrando...'
                                    : 'Participar en compra grupal' }}
                            </button>

                            <p class="mt-3 text-center text-xs text-gray-500">
                                Pago simulado. Si la oferta termina sin alcanzar
                                la meta, el pago será reembolsado automáticamente.
                            </p>

                        </form>

                        <p
                            v-else-if="metrics.available_quantity <= 0"
                            class="rounded-lg bg-gray-100 p-4"
                        >
                            Esta oferta ya no tiene unidades disponibles.
                        </p>

                        <p
                            v-else
                            class="rounded-lg bg-gray-100 p-4 text-sm"
                        >
                            Las compras grupales están disponibles para clientes.
                        </p>

                    </div>
                </div>
            </div>
        </main>
    </div>
</template>
