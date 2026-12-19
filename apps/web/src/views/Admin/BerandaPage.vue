<template>
  <div class="page-header">
    <div>
      <h1 class="page-title">Beranda</h1>
      <p class="page-subtitle">{{ tanggalPanjang() }}</p>
    </div>
  </div>

  <section class="home-section" aria-labelledby="data">
    <div class="home-head">
      <h2 id="data">Data yang Anda kelola</h2>
    </div>
    <div class="stats">
      <router-link v-for="s in stats" :key="s.route" :to="{ name: s.route }" class="stat">
        <span class="stat-value cond">{{ s.total ?? '–' }}</span>
        <span class="stat-label">{{ s.label }}</span>
      </router-link>
    </div>
  </section>

  <section class="home-section" aria-labelledby="tambah">
    <div class="home-head">
      <h2 id="tambah">Tambah data</h2>
    </div>
    <div class="quick-actions">
      <v-btn :to="{ name: 'admin.pegawai.create' }" variant="outlined" prepend-icon="mdi-plus">
        Akun pegawai
      </v-btn>
      <v-btn :to="{ name: 'admin.instruktur.create' }" variant="outlined" prepend-icon="mdi-plus">
        Instruktur
      </v-btn>
      <v-btn :to="{ name: 'admin.kelas.create' }" variant="outlined" prepend-icon="mdi-plus">
        Kelas
      </v-btn>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { instruktur, kelas, pegawai } from '@/api'
import type { Query } from '@/api/client'
import { useResource } from '@/composables/useResource'
import { tanggalPanjang } from '@/lib/today'

// Only the totals are needed, so ask for one row of each list
const total = async (list: (q: Query) => Promise<{ meta: { total: number } }>) =>
  (await list({ per_page: 1 })).meta.total
const counts = useResource<(number | null)[]>(
  () => Promise.all([total(pegawai.list), total(instruktur.list), total(kelas.list)]),
  [null, null, null],
)

const stats = computed(() => [
  { label: 'Akun pegawai', route: 'admin.pegawai.index', total: counts.data.value[0] },
  { label: 'Instruktur', route: 'admin.instruktur.index', total: counts.data.value[1] },
  { label: 'Kelas', route: 'admin.kelas.index', total: counts.data.value[2] },
])
</script>
