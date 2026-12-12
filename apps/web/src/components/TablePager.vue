<template>
	<div v-if="length > 1 || total > 0" class="d-flex align-center justify-space-between mt-4">
		<span style="color: #9ca3af; font-size: 0.8rem;">{{ total }} data</span>
		<v-pagination v-if="length > 1" v-model="page" :length="length" :total-visible="7" density="comfortable"
			active-color="orange" rounded="lg" />
	</div>
</template>

<script setup lang="ts">
// Page controls under a list from useTable (NFR-PRF-01)
defineProps<{ length: number; total: number }>()
const page = defineModel<number>({ required: true })
</script>
