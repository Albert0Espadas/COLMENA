
<script setup>
import { computed } from 'vue';
import InputError from '@/Components/InputError.vue';

const props = defineProps({
    form: Object,
    products: {
        type: Array,
        default: () => [],
    },
    editing: {
        type: Boolean,
        default: false,
    },
    regularPrice: {
        type: [String, Number],
        default: null,
    },
});

defineEmits(['submit']);

const selectedProduct = computed(() =>
    props.products.find(
        product => String(product.id) === String(props.form.product_id)
    )
);

const normalPrice = computed(() =>
    props.editing
        ? Number(props.regularPrice)
        : Number(selectedProduct.value?.base_price || 0)
);

const savings = computed(() =>
    Math.max(0, normalPrice.value - Number(props.form.unit_price))
);

const discount = computed(() =>
    normalPrice.value > 0
        ? (savings.value / normalPrice.value * 100).toFixed(2)
        : '0.00'
);
</script>

<template>
    <form @submit.prevent="$emit('submit')" class="space-y-5">

        <!-- PRODUCTO -->
        <div v-if="!editing">
            <label class="font-medium">Producto</label>

            <select
                v-model="form.product_id"
                required
                class="mt-1 block w-full rounded-lg border-gray-300"
            >
                <option value="" disabled>
                    Selecciona un producto
                </option>

                <option
                    v-for="product in products"
                    :key="product.id"
                    :value="product.id"
                >
                    {{ product.name }} - ${{ product.base_price }}
                </option>
            </select>

            <InputError :message="form.errors.product_id" />
        </div>

        <!-- TITULO -->
        <div>
            <label class="font-medium">Título de la oferta</label>

            <input
                v-model="form.title"
                type="text"
                maxlength="200"
                required
                class="mt-1 block w-full rounded-lg border-gray-300"
            />

            <InputError :message="form.errors.title" />
        </div>

        <!-- PRECIOS -->
        <div class="grid gap-4 sm:grid-cols-2">

            <div>
                <label class="font-medium">Precio normal</label>

                <input
                    :value="normalPrice.toFixed(2)"
                    disabled
                    class="mt-1 block w-full rounded-lg border-gray-300 bg-gray-100"
                />
            </div>

            <div>
                <label class="font-medium">Precio grupal</label>

                <input
                    :value="form.unit_price"
                    @input="form.unit_price = $event.target.value"
                    type="number"
                    min="0.01"
                    max="9999999999.99"
                    step="0.01"
                    required
                    class="mt-1 block w-full rounded-lg border-gray-300"
                />

                <InputError :message="form.errors.unit_price" />
            </div>

        </div>

        <!-- AHORRO -->
        <div class="rounded-lg bg-green-50 p-4 text-green-800">
            <p>Ahorro por unidad: ${{ savings.toFixed(2) }}</p>
            <p>Descuento: {{ discount }}%</p>
        </div>

        <!-- CANTIDADES -->
        <div class="grid gap-4 sm:grid-cols-2">

            <div>
                <label class="font-medium">Meta mínima de unidades</label>

                <input
                    v-model="form.min_quantity"
                    type="number"
                    min="1"
                    max="2147483647"
                    step="1"
                    required
                    class="mt-1 block w-full rounded-lg border-gray-300"
                />

                <InputError :message="form.errors.min_quantity" />
            </div>

            <div>
                <label class="font-medium">Cantidad máxima</label>

                <input
                    v-model="form.max_quantity"
                    type="number"
                    :min="form.min_quantity || 1"
                    max="2147483647"
                    step="1"
                    required
                    class="mt-1 block w-full rounded-lg border-gray-300"
                />

                <InputError :message="form.errors.max_quantity" />
            </div>

        </div>

        <!-- FECHA LIMITE -->
        <div>
            <label class="font-medium">Fecha límite de la oferta</label>

            <input
                v-model="form.ends_at"
                type="datetime-local"
                required
                class="mt-1 block w-full rounded-lg border-gray-300"
            />

            <InputError :message="form.errors.ends_at" />

            <p class="mt-2 text-sm text-gray-500">
                La oferta comenzará cuando el administrador la apruebe.
                La fecha utiliza la zona horaria del servidor.
            </p>
        </div>

        <InputError :message="form.errors.product" />
        <InputError :message="form.errors.supplier" />
        <InputError :message="form.errors.user" />
        <InputError :message="form.errors.offer" />

        <button
            type="submit"
            :disabled="form.processing"
            class="w-full rounded-lg bg-yellow-500 px-5 py-3 font-bold hover:bg-yellow-600 disabled:opacity-50"
        >
            {{ form.processing
                ? 'Guardando...'
                : editing
                    ? 'Guardar cambios'
                    : 'Crear oferta' }}
        </button>

    </form>
</template>
