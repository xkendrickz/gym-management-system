<template>
  <!-- A weight plate seen face on: the app's mark -->
  <svg
    class="brand-mark"
    :width="size"
    :height="size"
    viewBox="0 0 28 28"
    aria-hidden="true"
    focusable="false"
  >
    <circle cx="14" cy="14" r="11.5" fill="none" stroke-width="5" />
    <circle cx="14" cy="14" r="3" />
  </svg>
</template>

<script setup lang="ts">
withDefaults(defineProps<{ size?: number }>(), { size: 28 })
</script>

<style scoped>
.brand-mark {
  flex-shrink: 0;
  fill: rgb(var(--v-theme-primary));
  stroke: rgb(var(--v-theme-primary));
}
</style>
