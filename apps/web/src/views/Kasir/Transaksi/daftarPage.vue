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
                <span>
                  {{ TRANSACTION_LABEL[t.jenis] }}{{ t.nama_kelas ? ` · ${t.nama_kelas}` : '' }}
                  <span
                    v-if="t.status_pembatalan !== null"
                    class="d-block"
                    :class="PEMBATALAN[t.status_pembatalan].kelas"
                    :title="t.alasan_pembatalan ?? undefined"
                    >{{ PEMBATALAN[t.status_pembatalan].teks }}</span
                  >
                </span>
              </td>
              <td data-label="Member">{{ t.nama_member }}</td>
              <td data-label="Jumlah">
                <component
                  :is="t.status_pembatalan === VOID.Approved ? 's' : 'span'"
                  class="font-weight-bold"
                  >{{ rupiah(t.nominal) }}</component
                >
              </td>
              <td data-label="Kasir">{{ t.nama_pegawai ?? '—' }}</td>
              <td>
                <v-btn
                  size="small"
                  rounded="lg"
                  variant="outlined"
                  color="primary"
                  prepend-icon="mdi-printer"
                  @click="printStruk(t.jenis, t.id)"
                >
                  Cetak struk
                </v-btn>
                <v-btn
                  v-if="t.status_pembatalan === null || t.status_pembatalan === VOID.Rejected"
                  size="small"
                  variant="text"
                  color="error"
                  class="ml-1"
                  :aria-label="`Batalkan ${t.no_struk}`"
                  @click="tanya(t)"
                >
                  Batalkan
                </v-btn>
              </td>
            </tr>
          </tbody>
        </table>
        <TablePager v-model="page" :length="lastPage" :total="total" />
      </div>
    </v-card-text>
  </v-card>

  <ConfirmDialog
    v-if="target"
    v-model="dialog"
    title="Ajukan pembatalan"
    confirm-label="Ajukan ke MO"
    :loading="busy === 'batal'"
    @confirm="ajukan(target)"
  >
    <InfoRow label="Transaksi" :value="`${TRANSACTION_LABEL[target.jenis]} ${target.no_struk}`" />
    <InfoRow label="Member" :value="target.nama_member" />
    <InfoRow label="Jumlah" :value="rupiah(target.nominal)" />
    <div class="mt-4">
      <label class="field-label" for="f-alasan">Alasan pembatalan</label>
      <v-textarea
        id="f-alasan"
        v-model="alasan"
        rows="2"
        maxlength="500"
        placeholder="Misalnya: salah ketik jumlah, seharusnya Rp 1.000.000"
        :error-messages="errorAlasan"
      />
    </div>
    <p class="dialog-subtitle">
      Saldo, paket, atau masa aktif member baru berubah setelah MO menyetujui. Catat transaksi yang
      benar seperti biasa.
    </p>
  </ConfirmDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { pembatalan, transaksi } from '@/api'
import type { Meta, Transaksi, VoidStatus } from '@/api/types'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import InfoRow from '@/components/InfoRow.vue'
import TablePager from '@/components/TablePager.vue'
import { useList } from '@/composables/useList'
import { usePrint } from '@/composables/usePrint'
import { useAction } from '@/composables/useResource'
import { hariIni, hariTanggal, rupiah } from '@/lib/format'
import { TRANSACTION_LABEL, VOID } from '@/lib/status'

const PEMBATALAN: Record<VoidStatus, { teks: string; kelas: string }> = {
  0: { teks: 'Pembatalan menunggu MO', kelas: 'text-primary' },
  1: { teks: 'Dibatalkan', kelas: 'text-error' },
  2: { teks: 'Pembatalan ditolak', kelas: 'row-meta' },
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
    ...perJenis.map((r) => ({ ...r, label: TRANSACTION_LABEL[r.jenis] })),
  ]
})

// FR-DEP-04: a mistyped sale is voided by the MO, not edited
const { busy, act } = useAction()
const dialog = ref(false)
const target = ref<Transaksi | null>(null)
const alasan = ref('')
const errorAlasan = ref('')
watch(alasan, () => (errorAlasan.value = ''))

function tanya(t: Transaksi) {
  target.value = t
  alasan.value = ''
  errorAlasan.value = ''
  dialog.value = true
}

async function ajukan(t: Transaksi) {
  if (!alasan.value.trim()) {
    errorAlasan.value = 'Tulis alasannya, supaya MO bisa memutuskan.'
    return
  }
  const ok = await act(
    'batal',
    async () =>
      (await pembatalan.ajukan({ jenis: t.jenis, id_transaksi: t.id, alasan: alasan.value }))
        .message,
    'Gagal mengajukan pembatalan.',
  )
  if (!ok) return
  dialog.value = false
  await load()
}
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
