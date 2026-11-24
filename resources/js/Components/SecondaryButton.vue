<script setup lang="ts">
withDefaults(
    defineProps<{
        type?: 'button' | 'submit' | 'reset';
    }>(),
    {
        type: 'button',
    },
);
</script>

<template>
    <button :type="type" class="btn-secondary px-4 py-2 text-sm disabled:cursor-not-allowed disabled:opacity-50">
        <slot />
    </button>
</template>
