
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ProductForm from './ProductForm.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    product: Object,
});

const form = useForm({
    name: props.product.name,
    description: props.product.description,
    category: props.product.category,
    unit: props.product.unit,
    base_price: String(props.product.base_price),
});

// ACTUALIZAR PRODUCTO
const submit = () => {
    form.patch(
        route('products.update', props.product.id)
    );
};
</script>

<template>
    <Head title="Editar producto" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-gray-800">
                Editar producto
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-3xl px-4">

                <Link
                    :href="route('products.index')"
                    class="mb-4 inline-block text-gray-600 hover:underline"
                >
                    ← Volver a mis productos
                </Link>

                <div class="rounded-xl bg-white p-6 shadow">

                    <h3 class="text-2xl font-bold">
                        {{ product.name }}
                    </h3>

                    <p class="mb-6 mt-2 text-gray-500">
                        Actualiza la información de tu producto.
                    </p>

                    <ProductForm
                        :form="form"
                        button-text="Guardar cambios"
                        @submit="submit"
                    />

                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
