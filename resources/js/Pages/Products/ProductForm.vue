
<script setup>
import InputError from '@/Components/InputError.vue';

defineProps({
    form: {
        type: Object,
        required: true,
    },
    buttonText: {
        type: String,
        default: 'Guardar producto',
    },
});

defineEmits(['submit']);
</script>

<template>
    <form @submit.prevent="$emit('submit')" class="space-y-5">

        <!-- NOMBRE -->
        <div>
            <label class="font-medium">Nombre del producto</label>

            <input
                v-model="form.name"
                type="text"
                maxlength="200"
                required
                class="mt-1 block w-full rounded-lg border-gray-300"
            />

            <InputError :message="form.errors.name" />
        </div>

        <!-- DESCRIPCION -->
        <div>
            <label class="font-medium">Descripción</label>

            <textarea
                v-model="form.description"
                rows="4"
                maxlength="5000"
                required
                class="mt-1 block w-full rounded-lg border-gray-300"
            />

            <InputError :message="form.errors.description" />
        </div>

        <!-- CATEGORIA -->
        <div>
            <label class="font-medium">Categoría</label>

            <input
                v-model="form.category"
                type="text"
                maxlength="100"
                required
                placeholder="Ej. Tecnología"
                class="mt-1 block w-full rounded-lg border-gray-300"
            />

            <InputError :message="form.errors.category" />
        </div>

        <!-- UNIDAD -->
        <div>
            <label class="font-medium">Unidad de venta</label>

            <select
                v-model="form.unit"
                required
                class="mt-1 block w-full rounded-lg border-gray-300"
            >
                <option value="piece">Pieza</option>
                <option value="kg">Kilogramo</option>
                <option value="liter">Litro</option>
                <option value="box">Caja</option>
                <option value="package">Paquete</option>
            </select>

            <InputError :message="form.errors.unit" />
        </div>

        <!-- PRECIO -->
        <div>
            <label class="font-medium">Precio normal (MXN)</label>

            <input
                :value="form.base_price"
                @input="form.base_price = $event.target.value"
                type="number"
                min="0.01"
                max="9999999999.99"
                step="0.01"
                required
                placeholder="0.00"
                class="mt-1 block w-full rounded-lg border-gray-300"
            />

            <InputError :message="form.errors.base_price" />
        </div>

        <InputError :message="form.errors.user" />
        <InputError :message="form.errors.supplier" />
        <InputError :message="form.errors.product" />

        <!-- GUARDAR -->
        <button
            type="submit"
            :disabled="form.processing"
            class="w-full rounded-lg bg-yellow-500 px-4 py-3 font-bold text-black hover:bg-yellow-600 disabled:opacity-50"
        >
            {{ form.processing ? 'Guardando...' : buttonText }}
        </button>

    </form>
</template>
