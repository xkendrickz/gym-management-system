<template>
  <div class="page-header">
    <div>
      <h1 class="page-title">Daftar transaksi</h1>
      <p class="page-subtitle">
        {{ tgl === hariIni() ? 'Hari ini' : 'Tanggal' }}, {{ hariTanggal(tgl) }}. Uang yang
        diterima, tanpa bonus.
      </p>
    </div>
  </div>

  <div class="stats mb-6">
    <div v-for="r in ringkasan" :key="r.label" class="stat">
      <span class="stat-value uang">{{ rupiah(r.nominal) }}</span>
      <span class="stat-label">{{ r.label }} · {{ r.jumlah }} transaksi</span>
    </div>
  </div>

  <v-card class="table-card">
    <v-card-text class="pa-6">
      <div class="filters">
        <v-text-field
          v-model="search"
          aria-label="Cari"
          prepend-inner-icon="mdi-magnify"
          placeholder="Cari no struk atau member…"
          variant="outlined"
          density="comfortable"
          hide-details
        />
        <v-text-field
          v-model="tgl"
          aria-label="Tanggal"
          type="date"
          :max="hariIni()"
          variant="outlined"
          density="comfortable"
          hide-details
        />
        <v-checkbox
          v-model="saya"
          label="Hanya transaksi saya"
          density="comfortable"
          hide-details
        />
      </div>

      <div v-if="loading" class="d-flex justify-center pa-8">
        <v-progress-circular indeterminate color="primary" />
      </div>
      <div v-else class="table-wrapper">
        <table class="data-table stack-table">
          <thead>
            <tr>
              <th>Jam</th>
              <th>No. struk</th>
              <th>Jenis</th>
              <th>Member</th>
              <th>Jumlah</th>
              <th>Kasir</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="items.length === 0">
              <td colspan="7" class="empty-row">
                {{ search ? 'Transaksi tidak ditemukan.' : 'Belum ada transaksi.' }}
              </td>
            </tr>
            <tr v-for="t in items" :key="`${t.jenis}-${t.id}`">
              <td data-label="Jam">{{ t.jam ?? '—' }}</td>
              <td data-label="No. struk">{{ t.no_struk }}</td>
              <td data-label="Jenis">
                {{ JENIS[t.jenis] ?? t.jenis }}{{ t.nama_kelas ? ` · ${t.nama_kelas}` : '' }}
              </td>
              <td data-label="Member">{{ t.nama_member }}</td>
              <td data-label="Jumlah" class="font-weight-bold">{{ rupiah(t.nominal) }}</td>
              <td data-label="Kasir">{{ t.nama_pegawai ?? '—' }}</td>
              <td>
                <v-btn
                  size="small"
                  rounded="lg"
                  variant="outlined"
                  color="primary"
                  prepend-icon="mdi-printer"
                  @click="isReceiptType(t.jenis) && printStruk(t.jenis, t.id)"
                >
                  Cetak struk
                </v-btn>
              </td>
            </tr>
          </tbody>
        </table>
        <TablePager v-model="page" :length="lastPage" :total="total" />
      </div>
    </v-card-text>
  </v-card>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { transaksi } from '@/api'
import type { Meta } from '@/api/types'
import TablePager from '@/components/TablePager.vue'
import { useList } from '@/composables/useList'
import { usePrint } from '@/composables/usePrint'
import { hariIni, hariTanggal, rupiah } from '@/lib/format'
import { isReceiptType } from '@/lib/print'

const JENIS: Record<string, string> = {
  aktivasi: 'Aktivasi',
  depositReguler: 'Deposit reguler',
  depositKelas: 'Deposit kelas',
}

const route = useRoute()
const router = useRouter()
const { printStruk } = usePrint()

// The day and the "saya" filter live in the URL with the search and page,
// so the list comes back as it was after printing a receipt
const setQuery = (q: Record<string, string | undefined>) =>
  router.replace({ query: { ...route.query, hal: undefined, ...q } })
const tgl = computed({
  get: () => String(route.query.tgl || hariIni()),
  set: (v) => setQuery({ tgl: v && v !== hariIni() ? v : undefined }),
})
const saya = computed({
  get: () => route.query.saya === '1',
  set: (v) => setQuery({ saya: v ? '1' : undefined }),
})

const meta = ref<Meta<'transaksi.index'> | null>(null)
const { items, search, page, lastPage, total, loading, load } = useList(async (q) => {
  const hasil = await transaksi.list({ ...q, tanggal: tgl.value, saya: saya.value ? 1 : undefined })
  meta.value = hasil.meta
  return hasil
})
// On a later page the list itself goes back to page 1, which loads it
watch([tgl, saya], () => {
  if (route.name === 'kasir.transaksi' && page.value === 1) load()
})

// Totals of the whole day, to count the cash against
const ringkasan = computed(() => {
  const perJenis = meta.value?.ringkasan ?? []
  return [
    {
      label: 'Total',
      nominal: meta.value?.nominal ?? 0,
      jumlah: perJenis.reduce((n, r) => n + r.jumlah, 0),
    },
    ...perJenis.map((r) => ({ ...r, label: JENIS[r.jenis] ?? r.jenis })),
  ]
})
</script>

<style scoped>
/* Amounts are wider than the counts these tiles usually hold */
.stats {
  grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
}

.uang {
  font-size: 1.75rem;
  white-space: nowrap;
}

.filters {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 12px 16px;
  margin-bottom: 16px;
}

.filters > .v-text-field {
  flex: 1 1 200px;
  max-width: 320px;
}

.filters > .v-checkbox {
  flex: none;
}
</style>
