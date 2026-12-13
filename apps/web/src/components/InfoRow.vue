<template>
	<div class="info-row">
		<span class="info-label">{{ label }}</span>
		<span class="info-value">{{ value }}</span>
	</div>
</template>

<script setup lang="ts">
defineProps<{ label: string; value: string }>()
</script>

<style scoped>
.info-row {
	display: flex;
	justify-content: space-between;
	gap: 16px;
	padding: 6px 0;
	font-size: 0.875rem;
}

.info-row + .info-row {
	border-top: 1px solid rgba(255, 255, 255, 0.05);
}

.info-label {
	color: #9ca3af;
}

.info-value {
	color: #f1f5f9;
	text-align: right;
}
</style>
