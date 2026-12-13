<template>
	<v-progress-linear v-if="list.loading.value" indeterminate color="orange" class="my-3" />
	<v-btn v-else-if="list.hasMore()" block variant="text" color="orange" class="mt-2" @click="list.more()">
		Muat lagi
	</v-btn>
</template>

<script setup lang="ts">
import type { Ref } from 'vue'

defineProps<{ list: { loading: Ref<boolean>; hasMore: () => boolean; more: () => unknown } }>()
</script>
