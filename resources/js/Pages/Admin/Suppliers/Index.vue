
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    suppliers: Object,
});

const statuses = {
    pending: 'Pendiente',
    approved: 'Aprobado',
    rejected: 'Rechazado',
};

const statusClasses = {
    pending: 'bg-yellow-100 text-yellow-800',
    approved: 'bg-green-100 text-green-800',
    rejected: 'bg-red-100 text-red-800',
};
</script>

<template>
    <Head title="Administrar proveedores" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-gray-800">
                Administración de proveedores
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl px-4">

                <div
                    v-if="$page.props.flash?.success"
                    class="mb-4 rounded-lg bg-green-100 p-4 text-green-800"
                >
                    {{ $page.props.flash.success }}
                </div>

                <div class="overflow-hidden rounded-xl bg-white shadow">

                    <div class="border-b p-6">
                        <h3 class="text-2xl font-bold">
                            Solicitudes de proveedores
                        </h3>

                        <p class="mt-2 text-gray-500">
                            Consulta y administra los negocios registrados.
                        </p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-gray-100">
                                <tr>
                                    <th class="p-4">ID</th>
                                    <th class="p-4">Negocio</th>
                                    <th class="p-4">Usuario</th>
                                    <th class="p-4">Teléfono</th>
                                    <th class="p-4">Estado</th>
                                    <th class="p-4">Acciones</th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr
                                    v-for="supplier in suppliers.data"
                                    :key="supplier.id"
                                    class="border-b hover:bg-gray-50"
                                >
                                    <td class="p-4">
                                        {{ supplier.id }}
                                    </td>

                                    <td class="p-4 font-medium">
                                        {{ supplier.business_name }}
                                    </td>

                                    <td class="p-4">
                                        {{ supplier.user?.name }}
                                    </td>

                                    <td class="p-4">
                                        {{ supplier.phone }}
                                    </td>

                                    <td class="p-4">
                                        <span
                                            class="rounded-full px-3 py-1 text-sm"
                                            :class="statusClasses[supplier.status]"
                                        >
                                            {{ statuses[supplier.status] }}
                                        </span>
                                    </td>

                                    <td class="p-4">
                                        <Link
                                            :href="route('admin.suppliers.show', supplier.id)"
                                            class="rounded-lg bg-gray-900 px-4 py-2 text-sm text-white"
                                        >
                                            Revisar
                                        </Link>
                                    </td>
                                </tr>

                                <tr v-if="suppliers.data.length === 0">
                                    <td colspan="6" class="p-8 text-center text-gray-500">
                                        No hay proveedores registrados.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- PAGINACION -->
                    <div class="flex flex-wrap gap-3 p-6">
                        <Link
                            v-if="suppliers.prev_page_url"
                            :href="suppliers.prev_page_url"
                            class="rounded border px-4 py-2"
                        >
                            Anterior
                        </Link>

                        <span class="px-4 py-2">
                            Página {{ suppliers.current_page }}
                            de {{ suppliers.last_page }}
                        </span>

                        <Link
                            v-if="suppliers.next_page_url"
                            :href="suppliers.next_page_url"
                            class="rounded border px-4 py-2"
                        >
                            Siguiente
                        </Link>
                    </div>

                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
