
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    offers: Object,
    filters: Object,
});

const status = ref(props.filters?.status || '');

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

const filter = () => {
    router.get(
        route('admin.offers.index'),
        status.value ? { status: status.value } : {},
        {
            preserveState: true,
            replace: true,
        }
    );
};
</script>

<template>
    <Head title="Administrar ofertas" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold">
                Administración de ofertas
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl px-4">

                <div class="overflow-hidden rounded-xl bg-white shadow">

                    <div class="flex flex-wrap items-center justify-between gap-4 border-b p-6">

                        <h3 class="text-2xl font-bold">
                            Ofertas grupales
                        </h3>

                        <select
                            v-model="status"
                            @change="filter"
                            class="rounded-lg border-gray-300"
                        >
                            <option value="">Todos los estados</option>

                            <option
                                v-for="(label, value) in statuses"
                                :key="value"
                                :value="value"
                            >
                                {{ label }}
                            </option>
                        </select>

                    </div>

                    <div class="overflow-x-auto">

                        <table class="w-full text-left">

                            <thead class="bg-gray-100">
                                <tr>
                                    <th class="p-4">ID</th>
                                    <th class="p-4">Oferta</th>
                                    <th class="p-4">Proveedor</th>
                                    <th class="p-4">Precio grupal</th>
                                    <th class="p-4">Estado</th>
                                    <th class="p-4">Acciones</th>
                                </tr>
                            </thead>

                            <tbody>

                                <tr
                                    v-for="offer in offers.data"
                                    :key="offer.id"
                                    class="border-b"
                                >
                                    <td class="p-4">{{ offer.id }}</td>

                                    <td class="p-4 font-medium">
                                        {{ offer.title }}
                                    </td>

                                    <td class="p-4">
                                        {{ offer.product?.supplier?.business_name }}
                                    </td>

                                    <td class="p-4">
                                        ${{ offer.unit_price }}
                                    </td>

                                    <td class="p-4">
                                        {{ statuses[offer.status] }}
                                    </td>

                                    <td class="p-4">
                                        <Link
                                            :href="route('admin.offers.show', offer.id)"
                                            class="rounded-lg bg-gray-900 px-4 py-2 text-white"
                                        >
                                            Revisar
                                        </Link>
                                    </td>
                                </tr>

                                <tr v-if="!offers.data.length">
                                    <td colspan="6" class="p-8 text-center">
                                        No hay ofertas disponibles.
                                    </td>
                                </tr>

                            </tbody>
                        </table>
                    </div>

                    <div class="flex items-center gap-4 p-6">

                        <Link
                            v-if="offers.prev_page_url"
                            :href="offers.prev_page_url"
                            class="rounded border px-4 py-2"
                        >
                            Anterior
                        </Link>

                        <span>
                            Página {{ offers.current_page }}
                            de {{ offers.last_page }}
                        </span>

                        <Link
                            v-if="offers.next_page_url"
                            :href="offers.next_page_url"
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
