
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    offer: Object,
    metrics: Object,
});

const form = useForm({});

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

const submit = () => {
    if (confirm('¿Deseas enviar esta oferta a revisión?')) {
        form.patch(route('offers.submit', props.offer.id));
    }
};

const cancel = () => {
    if (confirm('¿Deseas cancelar esta oferta?')) {
        form.patch(route('offers.cancel', props.offer.id));
    }
};
</script>

<template>
    <Head :title="offer.title" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold">
                Detalles de la oferta
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-4xl px-4">

                <Link
                    :href="route('offers.index')"
                    class="mb-4 inline-block text-gray-600 hover:underline"
                >
                    ← Volver a mis ofertas
                </Link>

                <div
                    v-if="$page.props.flash?.success"
                    class="mb-4 rounded-lg bg-green-100 p-4 text-green-800"
                >
                    {{ $page.props.flash.success }}
                </div>

                <div class="rounded-xl bg-white p-6 shadow">

                    <span class="rounded-full bg-gray-100 px-3 py-1 text-sm">
                        {{ statuses[offer.status] }}
                    </span>

                    <h3 class="mt-4 text-3xl font-bold">
                        {{ offer.title }}
                    </h3>

                    <p class="mt-2 text-gray-500">
                        {{ offer.product.name }}
                    </p>

                    <div class="mt-6 grid gap-4 sm:grid-cols-3">

                        <div class="rounded-lg bg-gray-100 p-4">
                            <p class="text-sm">Precio normal</p>
                            <p class="text-2xl font-bold">
                                ${{ offer.regular_price }}
                            </p>
                        </div>

                        <div class="rounded-lg bg-green-100 p-4">
                            <p class="text-sm">Precio grupal</p>
                            <p class="text-2xl font-bold text-green-700">
                                ${{ offer.unit_price }}
                            </p>
                        </div>

                        <div class="rounded-lg bg-yellow-100 p-4">
                            <p class="text-sm">Descuento</p>
                            <p class="text-2xl font-bold">
                                {{ metrics.discount_percentage }}%
                            </p>
                        </div>

                    </div>

                    <!-- PROGRESO -->
                    <div class="mt-8">

                        <div class="flex justify-between">
                            <strong>Progreso colectivo</strong>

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

                        <div class="mt-4 space-y-2 text-gray-700">
                            <p>Unidades pagadas: {{ metrics.purchased_quantity }}</p>
                            <p>Meta mínima: {{ offer.min_quantity }}</p>
                            <p>Cantidad máxima: {{ offer.max_quantity }}</p>
                            <p>Unidades disponibles: {{ metrics.available_quantity }}</p>
                            <p>Unidades faltantes: {{ metrics.remaining_quantity }}</p>
                            <p>Inicio: {{ offer.starts_at || 'Pendiente de aprobación' }}</p>
                            <p>Fecha límite: {{ offer.ends_at }}</p>
                        </div>

                    </div>

                    <!-- REVISIONES -->
                    <div
                        v-if="offer.offer_reviews?.length"
                        class="mt-8 border-t pt-6"
                    >
                        <h3 class="mb-4 text-xl font-bold">
                            Revisiones administrativas
                        </h3>

                        <div
                            v-for="review in offer.offer_reviews"
                            :key="review.id"
                            class="mb-3 rounded-lg bg-gray-100 p-4"
                        >
                            <strong>
                                {{ review.decision === 'approved'
                                    ? 'Aprobada'
                                    : 'Rechazada' }}
                            </strong>

                            <p>{{ review.comments || 'Sin comentarios' }}</p>
                        </div>
                    </div>

                    <!-- ERRORES -->
                    <div class="mt-4">
                        <InputError :message="form.errors.offer" />
                        <InputError :message="form.errors.ends_at" />
                        <InputError :message="form.errors.product" />
                        <InputError :message="form.errors.user" />
                        <InputError :message="form.errors.supplier" />
                        <InputError :message="form.errors.payment" />
                        <InputError :message="form.errors.participation" />
                    </div>

                    <!-- ACCIONES -->
                    <div class="mt-8 flex flex-wrap gap-3">

                        <Link
                            v-if="offer.status === 'draft'"
                            :href="route('offers.edit', offer.id)"
                            class="rounded-lg border px-5 py-3"
                        >
                            Editar
                        </Link>

                        <button
                            v-if="offer.status === 'draft'"
                            @click="submit"
                            :disabled="form.processing"
                            class="rounded-lg bg-yellow-500 px-5 py-3 font-bold disabled:opacity-50"
                        >
                            Enviar a revisión
                        </button>

                        <button
                            v-if="
                                ['draft', 'pending_review', 'published'].includes(offer.status)
                                && metrics.purchased_quantity === 0
                            "
                            @click="cancel"
                            :disabled="form.processing"
                            class="rounded-lg bg-red-600 px-5 py-3 text-white disabled:opacity-50"
                        >
                            Cancelar oferta
                        </button>

                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
