<template>
  <PrintSheet :title="receipt?.title ?? 'Struk'" :ready="!!receipt" :error="error">
    <template #head>
      <p v-if="receipt?.noStruk" class="no-struk">
        No: {{ receipt.noStruk }}<br />{{ receipt.tanggal }}
      </p>
    </template>
    <template v-if="receipt">
      <span class="badge">{{ receipt.badge }}</span>
      <hr class="divider" />
      <template v-for="[label, value] in receipt.rows" :key="label">
        <p class="label">{{ label }}</p>
        <p class="value">{{ value }}</p>
      </template>
    </template>
  </PrintSheet>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import PrintSheet from '@/components/PrintSheet.vue'
import { isReceiptType, RECEIPTS, type Receipt } from '@/lib/print'
import { apiError } from '@/lib/apiError'

// /print/struk/:type/:id — a receipt or member card, printed in place of the
// old pop-up windows
const route = useRoute()
const receipt = ref<Receipt | null>(null)
const error = ref('')

onMounted(async () => {
  const type = String(route.params.type)
  if (!isReceiptType(type)) {
    error.value = 'Jenis struk tidak dikenal.'
    return
  }
  try {
    receipt.value = await RECEIPTS[type](String(route.params.id))
  } catch (e) {
    error.value = apiError(e)?.message ?? 'Gagal memuat struk.'
  }
})
</script>

<style scoped>
.no-struk {
  font-size: 12px;
  color: #6b7280;
  text-align: right;
  margin: 0;
}

.badge {
  display: inline-block;
  background: #f2c230;
  color: #15171a;
  font-size: 10px;
  padding: 2px 10px;
  border-radius: 99px;
  font-weight: 600;
}

.divider {
  border: none;
  border-top: 1px solid #e5e7eb;
  margin: 12px 0;
}

.label {
  font-size: 10px;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  margin: 0;
}

.value {
  font-size: 13px;
  color: #111;
  font-weight: 500;
  margin: 0 0 8px;
}
</style>
