
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import OfferForm from './OfferForm.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    offer: Object,
});

const form = useForm({
    title: props.offer.title,
    unit_price: String(props.offer.unit_price),
    min_quantity: props.offer.min_quantity,
    max_quantity: props.offer.max_quantity,
    ends_at: props.offer.ends_at.slice(0, 16),
});

const submit = () => {
    form.patch(route('offers.update', props.offer.id));
};
</script>

<template>
    <Head title="Editar oferta" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold">
                Editar oferta grupal
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-3xl px-4">

                <Link
                    :href="route('offers.show', offer.id)"
                    class="mb-4 inline-block text-gray-600 hover:underline"
                >
                    ← Volver a la oferta
                </Link>

                <div class="rounded-xl bg-white p-6 shadow">

                    <h3 class="text-2xl font-bold">
                        {{ offer.title }}
                    </h3>

                    <p class="mb-6 mt-2 text-gray-500">
                        Producto: {{ offer.product.name }}
                    </p>

                    <OfferForm
                        :form="form"
                        :editing="true"
                        :regular-price="offer.regular_price"
                        @submit="submit"
                    />

                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
