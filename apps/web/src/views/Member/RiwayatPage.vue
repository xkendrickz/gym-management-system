<template>
  <div>
    <div class="segmented" role="tablist">
      <button
        v-for="t in tabs"
        :key="t.value"
        type="button"
        role="tab"
        :aria-selected="tab === t.value"
        :class="{ active: tab === t.value }"
        @click="tab = t.value"
      >
        {{ t.label }}
      </button>
    </div>

    <template v-if="tab === 'presensi'">
      <p v-if="!presensi.loading.value && presensi.items.value.length === 0" class="app-empty">
        Belum ada presensi.
      </p>
      <div v-for="(p, i) in presensi.items.value" :key="`p-${i}`" class="app-card">
        <div class="app-card-row">
          <div>
            <p class="app-card-title">{{ p.kelas ?? p.nama_aktivitas }}</p>
            <p class="app-card-meta">{{ tanggal(p.tanggal) }} · {{ p.jenis }}</p>
          </div>
          <span class="app-chip" :class="chipClass(p.status)">{{ p.status }}</span>
        </div>
      </div>
      <MoreButton :list="presensi" />
    </template>

    <template v-else>
      <p v-if="!transaksi.loading.value && transaksi.items.value.length === 0" class="app-empty">
        Belum ada transaksi.
      </p>
      <div v-for="t in transaksi.items.value" :key="t.no_struk" class="app-card">
        <div class="app-card-row">
          <div>
            <p class="app-card-title">
              {{ t.nama_aktivitas }}<template v-if="t.kelas"> · {{ t.kelas }}</template>
            </p>
            <p class="app-card-meta">{{ tanggal(t.tanggal) }} · {{ t.no_struk }}</p>
          </div>
          <div class="text-right">
            <p class="app-card-title">{{ rupiah(t.nominal) }}</p>
            <p v-if="t.sesi" class="app-card-meta">{{ t.sesi }} sesi</p>
          </div>
        </div>
      </div>
      <MoreButton :list="transaksi" />
    </template>
  </div>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'
import { usePagedList } from '@/composables/useApp'
import { rupiah, tanggal } from '@/lib/format'
import MoreButton from '@/components/MoreButton.vue'
import type { HistoryPresensi, HistoryTransaksi } from '@/api/types'

// FR-ATT-05 attendance, FR-DEP-03 transactions
const tabs = [
  { value: 'presensi', label: 'Presensi' },
  { value: 'transaksi', label: 'Transaksi' },
] as const
const tab = ref<(typeof tabs)[number]['value']>('presensi')
const presensi = usePagedList<HistoryPresensi>(() => '/me/presensi')
const transaksi = usePagedList<HistoryTransaksi>(() => '/me/transaksi')

presensi.more()
watch(tab, (t) => {
  if (t === 'transaksi' && transaksi.items.value.length === 0) transaksi.more()
})

function chipClass(status: string) {
  if (status === 'Hadir') return 'success'
  if (status === 'Dibatalkan' || status === 'Kelas Libur') return 'danger'
  return 'muted'
}
</script>

<style scoped>
.segmented {
  display: flex;
  gap: 4px;
  padding: 4px;
  margin-bottom: 16px;
  background: rgb(var(--v-theme-surface));
  border: 1px solid rgba(var(--v-border-color), 0.08);
  border-radius: 12px;
}

.segmented button {
  flex: 1;
  background: transparent;
  border: 0;
  padding: 8px;
  border-radius: 9px;
  color: rgb(var(--v-theme-muted));
  font-size: 0.875rem;
  font-weight: 600;
}

.segmented button.active {
  background: rgba(var(--v-theme-primary), 0.18);
  color: rgb(var(--v-theme-primary-lighten-1));
}
</style>
