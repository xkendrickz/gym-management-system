<template>
  <p v-if="!list.loading.value && list.items.value.length === 0" class="app-empty">
    Belum ada pemberitahuan. Perubahan kelas Anda akan muncul di sini.
  </p>
  <article v-for="n in list.items.value" :key="n.id" class="app-card">
    <div class="app-card-row">
      <h2 class="app-card-title">{{ n.judul }}</h2>
      <span v-if="!n.dibaca" class="app-chip">Baru</span>
    </div>
    <p class="isi">{{ n.isi }}</p>
    <p class="app-card-meta">{{ hariTanggal(n.tanggal) }} {{ jam(n.tanggal) }}</p>
  </article>
  <MoreButton :list="list" />
</template>

<script setup lang="ts">
import { onMounted } from 'vue'
import { notifikasi } from '@/api'
import MoreButton from '@/components/MoreButton.vue'
import { useList } from '@/composables/useList'
import { useNotifikasi } from '@/composables/useNotifikasi'
import { hariTanggal, jam } from '@/lib/format'

// FR-NOT-01. Opening the page marks everything read; what was unread keeps
// its "Baru" until the next visit
const list = useList(notifikasi.list, { append: true })
const { tandaiDibaca } = useNotifikasi()

onMounted(async () => {
  await list.more()
  if (list.items.value.some((n) => !n.dibaca)) await tandaiDibaca().catch(() => {})
})
</script>

<style scoped>
.isi {
  margin: 4px 0 6px;
  font-size: 0.9375rem;
  line-height: 1.45;
}
</style>
