<template>
  <div>
    <p v-if="!history.loading.value && history.items.value.length === 0" class="app-empty">
      Belum ada riwayat.
    </p>
    <div v-for="(h, i) in history.items.value" :key="i" class="app-card">
      <div class="app-card-row">
        <div>
          <p class="app-card-title">{{ h.nama_kelas }}</p>
          <p class="app-card-meta">
            {{ hariTanggal(h.hari) }}
            <template v-if="h.mulai_kelas">
              · {{ jam(h.mulai_kelas) }}–{{ jam(h.selesai_kelas) }}</template
            >
          </p>
          <p v-if="h.izin" class="app-card-meta">Izin: {{ h.izin }}</p>
        </div>
        <span v-if="h.izin" class="app-chip muted">Izin</span>
        <span v-else-if="h.terlambat_menit" class="app-chip danger"
          >Terlambat {{ h.terlambat_menit }} menit</span
        >
        <span v-else-if="h.mulai_kelas" class="app-chip success">Tepat waktu</span>
      </div>
    </div>
    <MoreButton :list="history" />
  </div>
</template>

<script setup lang="ts">
import { me } from '@/api'
import { useList } from '@/composables/useList'
import { hariTanggal, jam } from '@/lib/format'
import MoreButton from '@/components/MoreButton.vue'

// FR-ATT-06: sessions taught with times, and leave taken
const history = useList(me.riwayat, { append: true })
history.more()
</script>
