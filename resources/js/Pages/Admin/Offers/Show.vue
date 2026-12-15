
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    offer: Object,
    metrics: Object,
});

const approveForm = useForm({
    comments: '',
});

const rejectForm = useForm({
    reason: '',
});

const cancelForm = useForm({});

const approve = () => {
    if (confirm('¿Deseas aprobar y publicar esta oferta?')) {
        approveForm.patch(
            route('admin.offers.approve', props.offer.id)
        );
    }
};

const reject = () => {
    if (confirm('¿Deseas rechazar esta oferta?')) {
        rejectForm.patch(
            route('admin.offers.reject', props.offer.id)
        );
    }
};

const cancel = () => {
    if (confirm('¿Deseas cancelar la oferta? Los pagos correspondientes serán reembolsados de forma simulada.')) {
        cancelForm.patch(
            route('admin.offers.cancel', props.offer.id)
        );
    }
};
</script>

<template>
    <Head title="Revisar oferta" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold">
                Revisión administrativa
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-4xl px-4">

                <Link
                    :href="route('admin.offers.index')"
                    class="mb-4 inline-block text-gray-600 hover:underline"
                >
                    ← Volver a ofertas
                </Link>

                <div
                    v-if="$page.props.flash?.success"
                    class="mb-4 rounded-lg bg-green-100 p-4 text-green-800"
                >
                    {{ $page.props.flash.success }}
                </div>

                <div class="rounded-xl bg-white p-6 shadow">

                    <h3 class="text-3xl font-bold">
                        {{ offer.title }}
                    </h3>

                    <div class="mt-6 space-y-3">

                        <p><strong>Proveedor:</strong> {{ offer.product.supplier.business_name }}</p>
                        <p><strong>Producto:</strong> {{ offer.product.name }}</p>
                        <p><strong>Precio normal:</strong> ${{ offer.regular_price }}</p>
                        <p><strong>Precio grupal:</strong> ${{ offer.unit_price }}</p>
                        <p><strong>Descuento:</strong> {{ metrics.discount_percentage }}%</p>
                        <p><strong>Meta mínima:</strong> {{ offer.min_quantity }}</p>
                        <p><strong>Cantidad máxima:</strong> {{ offer.max_quantity }}</p>
                        <p><strong>Unidades pagadas:</strong> {{ metrics.purchased_quantity }}</p>
                        <p><strong>Progreso:</strong> {{ metrics.progress_percentage }}%</p>
                        <p><strong>Fecha límite:</strong> {{ offer.ends_at }}</p>
                        <p><strong>Estado:</strong> {{ offer.status }}</p>

                    </div>

                    <!-- HISTORIAL -->
                    <div
                        v-if="offer.offer_reviews?.length"
                        class="mt-6 border-t pt-6"
                    >
                        <h3 class="mb-4 text-xl font-bold">
                            Historial de revisiones
                        </h3>

                        <div
                            v-for="review in offer.offer_reviews"
                            :key="review.id"
                            class="mb-3 rounded-lg bg-gray-100 p-4"
                        >
                            <p>{{ review.decision }}</p>
                            <p>{{ review.comments || 'Sin comentarios' }}</p>
                            <p class="text-sm text-gray-500">
                                Administrador: {{ review.admin?.name }}
                            </p>
                        </div>
                    </div>

                    <!-- REVISION -->
                    <div
                        v-if="offer.status === 'pending_review'"
                        class="mt-8 space-y-6 border-t pt-6"
                    >

                        <form @submit.prevent="approve">

                            <label class="font-medium">
                                Comentarios de aprobación (opcional)
                            </label>

                            <textarea
                                v-model="approveForm.comments"
                                maxlength="1000"
                                class="mt-2 block w-full rounded-lg border-gray-300"
                            />

                            <button
                                type="submit"
                                :disabled="approveForm.processing || rejectForm.processing || cancelForm.processing"
                                class="mt-4 w-full rounded-lg bg-green-600 px-5 py-3 font-bold text-white disabled:opacity-50"
                            >
                                Aprobar y publicar
                            </button>

                        </form>

                        <form @submit.prevent="reject">

                            <label class="font-medium">
                                Motivo del rechazo
                            </label>

                            <textarea
                                v-model="rejectForm.reason"
                                required
                                maxlength="1000"
                                class="mt-2 block w-full rounded-lg border-gray-300"
                            />

                            <button
                                type="submit"
                                :disabled="rejectForm.processing || approveForm.processing || cancelForm.processing"
                                class="mt-4 w-full rounded-lg bg-red-600 px-5 py-3 font-bold text-white disabled:opacity-50"
                            >
                                Rechazar oferta
                            </button>

                        </form>

                    </div>

                    <!-- CANCELAR -->
                    <div class="mt-6">

                        <button
                            v-if="['draft', 'pending_review', 'published', 'goal_reached'].includes(offer.status)"
                            @click="cancel"
                            :disabled="cancelForm.processing || approveForm.processing || rejectForm.processing"
                            class="rounded-lg border border-red-600 px-5 py-3 text-red-600 disabled:opacity-50"
                        >
                            Cancelar oferta
                        </button>

                    </div>

                    <!-- ERRORES -->
                    <div class="mt-4 space-y-1">

                        <template
                            v-for="(currentForm, index) in [approveForm, rejectForm, cancelForm]"
                            :key="index"
                        >
                            <InputError
                                v-for="(message, field) in currentForm.errors"
                                :key="field"
                                :message="message"
                            />
                        </template>

                    </div>

                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
