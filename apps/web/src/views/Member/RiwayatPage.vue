<template>
  <div>
    <div class="segmented" role="tablist" aria-label="Jenis riwayat">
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
            <p class="app-card-meta">
              {{ tanggal(p.tanggal) }} ·
              {{ jenisLabel(p.jenis) }}
            </p>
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
            <p class="app-card-title num">
              <component :is="t.dibatalkan ? 's' : 'span'">{{ rupiah(t.nominal) }}</component>
            </p>
            <p v-if="t.dibatalkan" class="app-chip danger">Dibatalkan</p>
            <p v-else-if="t.sesi" class="app-card-meta">{{ t.sesi }} sesi</p>
          </div>
        </div>
      </div>
      <MoreButton :list="transaksi" />
    </template>
  </div>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'
import { me } from '@/api'
import { useList } from '@/composables/useList'
import { jam, rupiah, tanggal } from '@/lib/format'
import MoreButton from '@/components/MoreButton.vue'

// FR-ATT-05 attendance, FR-DEP-03 transactions
const tabs = [
  { value: 'presensi', label: 'Presensi' },
  { value: 'transaksi', label: 'Transaksi' },
] as const
const tab = ref<(typeof tabs)[number]['value']>('presensi')
const presensi = useList(me.presensi, { append: true })
const transaksi = useList(me.transaksi, { append: true })

presensi.more()
watch(tab, (t) => {
  if (t === 'transaksi' && transaksi.items.value.length === 0) transaksi.more()
})

// A gym visit's kind is its slot time, "07:00:00"
const jenisLabel = (jenis: string) => (/^\d{2}:\d{2}/.test(jenis) ? `slot ${jam(jenis)}` : jenis)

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
  border-radius: 12px;
}

.segmented button {
  flex: 1;
  min-height: 44px;
  background: transparent;
  border: 0;
  border-radius: 9px;
  color: rgb(var(--v-theme-muted));
  font-size: 0.9375rem;
  font-weight: 600;
}

.segmented button:hover {
  color: rgb(var(--v-theme-on-surface));
}

.segmented button.active {
  background: rgb(var(--v-theme-secondary));
  color: rgb(var(--v-theme-on-secondary));
}
</style>
