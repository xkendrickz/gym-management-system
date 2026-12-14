<template>
  <v-progress-linear v-if="list.loading.value" indeterminate color="primary" class="my-3" />
  <v-btn
    v-else-if="list.hasMore.value"
    block
    variant="text"
    color="primary"
    class="mt-2"
    @click="list.more()"
  >
    Muat lagi
  </v-btn>
</template>

<script setup lang="ts">
import type { Ref } from 'vue'

// "Muat lagi" under a list from useList(..., { append: true })
defineProps<{ list: { loading: Ref<boolean>; hasMore: Ref<boolean>; more: () => unknown } }>()
</script>
