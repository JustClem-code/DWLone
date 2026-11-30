<template>
    <label class="inline-flex cursor-pointer items-center gap-3 select-none">
        <input v-model="model" type="checkbox" class="peer sr-only" :disabled="disabled" />

        <!-- Piste du switch -->
        <span class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full bg-gray-300 transition-colors duration-200
             peer-checked:bg-emerald-500
             peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-500/50 peer-focus-visible:ring-offset-2
             peer-disabled:cursor-not-allowed peer-disabled:opacity-50
             peer-checked:[&>span]:translate-x-5">
            <!-- Curseur -->
            <span class="ml-1 block h-4 w-4 rounded-full bg-white shadow transition-transform duration-200"></span>
        </span>

        <span v-if="label" class="text-sm font-medium text-gray-800">
            {{ label }}
        </span>
    </label>
</template>

<script setup>

const props = defineProps({
    label: String,
    disabled: Boolean,
})

const model = defineModel({
    type: Boolean,
    default: false,
})
</script>