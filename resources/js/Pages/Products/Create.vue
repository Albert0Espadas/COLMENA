
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ProductForm from './ProductForm.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    description: '',
    category: '',
    unit: 'piece',
    base_price: '',
});

// REGISTRAR PRODUCTO
const submit = () => {
    form.post(route('products.store'));
};
</script>

<template>
    <Head title="Nuevo producto" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-gray-800">
                Registrar producto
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
                        Nuevo producto
                    </h3>

                    <p class="mb-6 mt-2 text-gray-500">
                        Agrega un producto al catálogo de tu negocio.
                    </p>

                    <ProductForm
                        :form="form"
                        button-text="Registrar producto"
                        @submit="submit"
                    />

                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
