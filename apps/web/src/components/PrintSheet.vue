<template>
  <div class="print-page">
    <div class="print-toolbar">
      <v-btn variant="text" prepend-icon="mdi-arrow-left" @click="back">Kembali</v-btn>
      <v-btn
        class="save-btn"
        prepend-icon="mdi-printer"
        rounded="lg"
        :disabled="!ready"
        @click="print"
      >
        Cetak
      </v-btn>
    </div>

    <p v-if="error" class="print-error">{{ error }}</p>
    <v-progress-linear v-else-if="!ready" indeterminate />
    <div v-else class="print-sheet" :style="{ '--sheet-width': `${width}px` }">
      <div class="print-head">
        <div>
          <p class="gym-name">{{ GYM_NAME }}</p>
          <p class="address">{{ GYM_ADDRESS }}</p>
        </div>
        <slot name="head" />
      </div>
      <slot />
    </div>
  </div>
</template>

<script setup lang="ts">
import { nextTick, watch } from 'vue'
import { useRouter } from 'vue-router'
import { GYM_ADDRESS, GYM_NAME } from '@/lib/print'

// A printable sheet on its own route: white on screen and on paper, with
// Kembali/Cetak buttons that are not printed. It prints once when ready.
const props = withDefaults(
  defineProps<{ title: string; ready: boolean; error?: string; width?: number }>(),
  { error: '', width: 380 },
)

const router = useRouter()

function print() {
  window.print()
}

function back() {
  if (window.history.length > 1) router.back()
  else router.push('/')
}

watch(
  () => props.ready,
  async (ready) => {
    if (!ready) return
    document.title = props.title
    await nextTick()
    print()
  },
)
</script>

<style scoped>
/* Paper colours on purpose: a receipt prints black on white, whatever the app theme */
.print-page {
  min-height: 100vh;
  background: #f5f5f5;
  color: #111;
  padding: 24px 16px 40px;
}

.print-toolbar {
  max-width: 650px;
  margin: 0 auto 16px;
  display: flex;
  justify-content: space-between;
  color: #111;
}

.print-error {
  text-align: center;
  color: #b91c1c;
}

.print-sheet {
  max-width: var(--sheet-width);
  margin: 0 auto;
  background: #fff;
  border-radius: 12px;
  padding: 24px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
  font-family: 'Segoe UI', sans-serif;
}

.print-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 16px;
  margin-bottom: 16px;
}

.gym-name {
  font-size: 20px;
  font-weight: 800;
  color: #f97316;
  margin: 0 0 2px;
}

.address {
  font-size: 11px;
  color: #6b7280;
  margin: 0;
}

@media print {
  .print-toolbar {
    display: none;
  }

  .print-page {
    background: #fff;
    padding: 0;
  }

  .print-sheet {
    box-shadow: none;
    padding: 0;
  }
}
</style>
