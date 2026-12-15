
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import OfferForm from './OfferForm.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    products: Array,
});

const form = useForm({
    product_id: '',
    title: '',
    unit_price: '',
    min_quantity: 1,
    max_quantity: 10,
    ends_at: '',
});

const submit = () => {
    form.post(route('offers.store'));
};
</script>

<template>
    <Head title="Nueva oferta" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold">
                Crear oferta grupal
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-3xl px-4">

                <Link
                    :href="route('offers.index')"
                    class="mb-4 inline-block text-gray-600 hover:underline"
                >
                    ← Volver a mis ofertas
                </Link>

                <div class="rounded-xl bg-white p-6 shadow">

                    <h3 class="mb-6 text-2xl font-bold">
                        Nueva oferta grupal
                    </h3>

                    <OfferForm
                        v-if="products.length"
                        :form="form"
                        :products="products"
                        @submit="submit"
                    />

                    <div v-else>
                        <p class="mb-4 text-gray-500">
                            Necesitas tener al menos un producto activo.
                        </p>

                        <Link
                            :href="route('products.create')"
                            class="inline-block rounded-lg bg-yellow-500 px-5 py-3 font-bold"
                        >
                            Registrar producto
                        </Link>
                    </div>

                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
