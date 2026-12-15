<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    supplier: Object,
});

const approveForm = useForm({});

const rejectForm = useForm({
    reason: '',
});

const statuses = {
    pending: 'Pendiente de revisión',
    approved: 'Aprobado',
    rejected: 'Rechazado',
};

// APROBAR PROVEEDOR
const approve = () => {
    if (confirm('¿Deseas aprobar este proveedor?')) {
        approveForm.patch(
            route('admin.suppliers.approve', props.supplier.id)
        );
    }
};

// RECHAZAR PROVEEDOR
const reject = () => {
    if (confirm('¿Deseas rechazar esta solicitud?')) {
        rejectForm.patch(
            route('admin.suppliers.reject', props.supplier.id)
        );
    }
};
</script>

<template>
    <Head title="Revisar proveedor" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-gray-800">
                Revisar proveedor
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-3xl px-4">

                <Link
                    :href="route('admin.suppliers.index')"
                    class="mb-4 inline-block text-gray-600 hover:underline"
                >
                    ← Volver a proveedores
                </Link>

                <div class="rounded-xl bg-white p-6 shadow">

                    <h3 class="text-2xl font-bold">
                        {{ supplier.business_name }}
                    </h3>

                    <div class="mt-6 space-y-4">

                        <p>
                            <strong>ID:</strong>
                            {{ supplier.id }}
                        </p>

                        <p>
                            <strong>Solicitante:</strong>
                            {{ supplier.user?.name }}
                        </p>

                        <p>
                            <strong>Correo:</strong>
                            {{ supplier.user?.email }}
                        </p>

                        <p>
                            <strong>Teléfono:</strong>
                            {{ supplier.phone }}
                        </p>

                        <p>
                            <strong>Descripción:</strong>
                            {{ supplier.description || 'Sin descripción' }}
                        </p>

                        <p>
                            <strong>Dirección:</strong>
                            {{ supplier.address }}
                        </p>

                        <p>
                            <strong>Estado:</strong>
                            {{ statuses[supplier.status] }}
                        </p>

                        <p v-if="supplier.reviewer">
                            <strong>Revisado por:</strong>
                            {{ supplier.reviewer.name }}
                        </p>

                        <p v-if="supplier.reviewed_at">
                            <strong>Fecha de revisión:</strong>
                            {{ supplier.reviewed_at }}
                        </p>

                        <p v-if="supplier.rejection_reason">
                            <strong>Motivo del rechazo:</strong>
                            {{ supplier.rejection_reason }}
                        </p>

                    </div>

                    <!-- ACCIONES -->
                    <div
                        v-if="supplier.status === 'pending'"
                        class="mt-8 space-y-6 border-t pt-6"
                    >
                        <div>
                            <button
                                @click="approve"
                                :disabled="approveForm.processing || rejectForm.processing"
                                class="w-full rounded-lg bg-green-600 px-4 py-3 font-bold text-white hover:bg-green-700 disabled:opacity-50"
                            >
                                Aprobar proveedor
                            </button>

                            <InputError :message="approveForm.errors.supplier" />
                            <InputError :message="approveForm.errors.user" />
                            <InputError :message="approveForm.errors.admin" />
                        </div>

                        <form @submit.prevent="reject">
                            <label class="font-medium">
                                Motivo del rechazo
                            </label>

                            <textarea
                                v-model="rejectForm.reason"
                                rows="4"
                                maxlength="1000"
                                required
                                class="mt-2 block w-full rounded-lg border-gray-300"
                                placeholder="Explica el motivo del rechazo..."
                            />

                            <InputError :message="rejectForm.errors.reason" />
                            <InputError :message="rejectForm.errors.supplier" />
                            <InputError :message="rejectForm.errors.user" />
                            <InputError :message="rejectForm.errors.admin" />

                            <button
                                type="submit"
                                :disabled="rejectForm.processing || approveForm.processing"
                                class="mt-4 w-full rounded-lg bg-red-600 px-4 py-3 font-bold text-white hover:bg-red-700 disabled:opacity-50"
                            >
                                Rechazar solicitud
                            </button>
                        </form>
                    </div>

                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
