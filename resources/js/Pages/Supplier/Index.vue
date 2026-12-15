<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, useForm } from '@inertiajs/vue3';

defineProps({
    supplier: Object,
});

const form = useForm({
    business_name: '',
    phone: '',
    description: '',
    address: '',
});

const statuses = {
    pending: 'Pendiente de revisión',
    approved: 'Aprobado',
    rejected: 'Rechazado',
};

const statusClasses = {
    pending: 'bg-yellow-100 text-yellow-800',
    approved: 'bg-green-100 text-green-800',
    rejected: 'bg-red-100 text-red-800',
};

// ENVIAR SOLICITUD
const submit = () => {
    form.post(route('supplier.store'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Solicitud de proveedor" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-gray-800">
                Proveedores
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-3xl px-4">

                <div
                    v-if="$page.props.flash?.success"
                    class="mb-4 rounded-lg bg-green-100 p-4 text-green-800"
                >
                    {{ $page.props.flash.success }}
                </div>

                <!-- ESTADO DE SOLICITUD -->
                <div
                    v-if="supplier"
                    class="rounded-xl bg-white p-6 shadow"
                >
                    <h3 class="mb-4 text-2xl font-bold">
                        Mi solicitud
                    </h3>

                    <span
                        class="rounded-full px-3 py-1 text-sm font-semibold"
                        :class="statusClasses[supplier.status]"
                    >
                        {{ statuses[supplier.status] }}
                    </span>

                    <div class="mt-6 space-y-4">
                        <p>
                            <strong>Negocio:</strong>
                            {{ supplier.business_name }}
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
                    </div>

                    <div
                        v-if="supplier.status === 'pending'"
                        class="mt-6 rounded-lg bg-yellow-50 p-4"
                    >
                        Tu solicitud está siendo revisada por un administrador.
                    </div>

                    <div
                        v-if="supplier.status === 'approved'"
                        class="mt-6 rounded-lg bg-green-50 p-4"
                    >
                        ¡Felicidades! Ya eres proveedor de COLMENA.
                    </div>

                    <div
                        v-if="supplier.status === 'rejected'"
                        class="mt-6 rounded-lg bg-red-50 p-4"
                    >
                        <strong>Motivo del rechazo:</strong>
                        <p>{{ supplier.rejection_reason }}</p>
                    </div>
                </div>

                <!-- FORMULARIO -->
                <div
                    v-else-if="$page.props.auth.user.role === 'customer'"
                    class="rounded-xl bg-white p-6 shadow"
                >
                    <h3 class="text-2xl font-bold">
                        Conviértete en proveedor
                    </h3>

                    <p class="mb-6 mt-2 text-gray-500">
                        Registra tu negocio y comienza a vender en COLMENA.
                    </p>

                    <form @submit.prevent="submit" class="space-y-5">

                        <div>
                            <label class="font-medium">
                                Nombre del negocio
                            </label>

                            <input
                                v-model="form.business_name"
                                type="text"
                                maxlength="200"
                                required
                                class="mt-1 block w-full rounded-lg border-gray-300"
                            />

                            <InputError :message="form.errors.business_name" />
                        </div>

                        <div>
                            <label class="font-medium">
                                Teléfono
                            </label>

                            <input
                                v-model="form.phone"
                                type="tel"
                                maxlength="20"
                                required
                                class="mt-1 block w-full rounded-lg border-gray-300"
                            />

                            <InputError :message="form.errors.phone" />
                        </div>

                        <div>
                            <label class="font-medium">
                                Descripción
                            </label>

                            <textarea
                                v-model="form.description"
                                rows="4"
                                maxlength="2000"
                                class="mt-1 block w-full rounded-lg border-gray-300"
                            />

                            <InputError :message="form.errors.description" />
                        </div>

                        <div>
                            <label class="font-medium">
                                Dirección
                            </label>

                            <textarea
                                v-model="form.address"
                                rows="3"
                                maxlength="500"
                                required
                                class="mt-1 block w-full rounded-lg border-gray-300"
                            />

                            <InputError :message="form.errors.address" />
                        </div>

                        <InputError :message="form.errors.supplier" />
                        <InputError :message="form.errors.user" />

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="w-full rounded-lg bg-yellow-500 px-4 py-3 font-bold text-black hover:bg-yellow-600 disabled:opacity-50"
                        >
                            {{ form.processing ? 'Enviando...' : 'Enviar solicitud' }}
                        </button>

                    </form>
                </div>

                <div v-else class="rounded-xl bg-white p-6 shadow">
                    No se encontró tu perfil de proveedor.
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>


