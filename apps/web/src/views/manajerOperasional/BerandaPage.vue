<template>
  <div class="page-header">
    <div>
      <h1 class="page-title">Beranda</h1>
      <p class="page-subtitle">{{ tanggalPanjang() }}</p>
    </div>
    <div class="quick-actions">
      <v-btn :to="{ name: 'mo.jadwalUmum.create' }" class="new-btn" prepend-icon="mdi-plus">
        Tambah jadwal umum
      </v-btn>
      <v-btn :to="{ name: 'mo.jadwalHarian.index' }" variant="outlined">Jadwal harian</v-btn>
    </div>
  </div>

  <section class="home-section" aria-labelledby="kelas-hari-ini">
    <div class="home-head">
      <h2 id="kelas-hari-ini">Kelas hari ini</h2>
      <router-link :to="{ name: 'mo.presensiInstruktur' }" class="home-link">
        Catat presensi instruktur
      </router-link>
    </div>
    <v-progress-linear v-if="sesi.loading.value" indeterminate />
    <div v-else-if="sesi.data.value.length" class="tiles">
      <div v-for="s in sesi.data.value" :key="s.id_jadwal_harian" class="tile">
        <p class="tile-time cond ma-0">{{ jam(s.jam) }}</p>
        <p class="font-weight-bold mt-2 mb-0">{{ s.nama_kelas }}</p>
        <p class="tile-meta mt-0">{{ s.nama_instruktur ?? '—' }}</p>
        <p class="tile-meta" :class="kehadiran(s).kelas">{{ kehadiran(s).teks }}</p>
      </div>
    </div>
    <p v-else class="home-panel home-empty">Tidak ada kelas hari ini.</p>
  </section>

  <section v-if="terlewat.data.value.length" class="home-section" aria-labelledby="terlewat">
    <div class="home-head">
      <h2 id="terlewat">Presensi belum lengkap</h2>
    </div>
    <ul class="home-panel row-list">
      <li v-for="s in terlewat.data.value" :key="s.id_jadwal_harian">
        <span class="row-main">
          <span class="row-title">
            {{ s.nama_kelas }} · {{ hariTanggal(s.hari) }} {{ jam(s.jam) }}
          </span>
          <span class="row-meta">{{ kurang(s) }}</span>
        </span>
        <router-link
          :to="{ name: 'mo.presensiInstruktur', query: { tgl: s.hari } }"
          class="home-link"
        >
          Lengkapi
        </router-link>
      </li>
    </ul>
  </section>

  <section class="home-section" aria-labelledby="izin-menunggu">
    <div class="home-head">
      <h2 id="izin-menunggu">Izin menunggu konfirmasi</h2>
      <router-link :to="{ name: 'mo.izin.index' }" class="home-link">Buka izin</router-link>
    </div>
    <div class="home-panel">
      <v-progress-linear v-if="izin.loading.value" indeterminate />
      <ul v-else-if="izin.data.value.length" class="row-list">
        <li v-for="i in izin.data.value" :key="i.id_izin">
          <span class="row-main">
            <span class="row-title">{{ i.nama_instruktur }}</span>
            <span class="row-meta">
              {{ i.nama_kelas }} · {{ hariTanggal(i.tanggal_izin) }} {{ jam(i.jam) }}
            </span>
          </span>
          <router-link :to="{ name: 'mo.izin.index' }" class="home-link">Tinjau</router-link>
        </li>
      </ul>
      <p v-else class="home-empty">Tidak ada izin yang perlu dikonfirmasi.</p>
    </div>
  </section>

  <section
    v-if="pembatalan.data.value.length"
    class="home-section"
    aria-labelledby="pembatalan-menunggu"
  >
    <div class="home-head">
      <h2 id="pembatalan-menunggu">Pembatalan menunggu keputusan</h2>
      <router-link :to="{ name: 'mo.pembatalan' }" class="home-link">Buka pembatalan</router-link>
    </div>
    <ul class="home-panel row-list">
      <li v-for="p in pembatalan.data.value" :key="p.id_pembatalan">
        <span class="row-main">
          <span class="row-title">
            {{ TRANSACTION_LABEL[p.jenis] }} {{ rupiah(p.nominal) }} · {{ p.nama_member }}
          </span>
          <span class="row-meta">{{ p.alasan }}</span>
        </span>
        <router-link :to="{ name: 'mo.pembatalan' }" class="home-link">Tinjau</router-link>
      </li>
    </ul>
  </section>
</template>

<script setup lang="ts">
import { izin as izinApi, pembatalan as pembatalanApi, presensiInstruktur } from '@/api'
import type { Izin, Pembatalan, SesiInstruktur } from '@/api/types'
import { useResource } from '@/composables/useResource'
import { hariTanggal, jam, rupiah } from '@/lib/format'
import { TRANSACTION_LABEL } from '@/lib/status'
import { jamSekarang, tanggalPanjang } from '@/lib/today'

const sesi = useResource<SesiInstruktur[]>(() => presensiInstruktur.list(), [])
// FR-ATT-07: the last two days' classes that miss attendance
const terlewat = useResource<SesiInstruktur[]>(() => presensiInstruktur.list({ terlewat: 1 }), [])
const izin = useResource<Izin[]>(
  async () => (await izinApi.list({ konfirmasi: '0', per_page: 20 })).items,
  [],
)
const pembatalan = useResource<Pembatalan[]>(
  async () => (await pembatalanApi.list({ status: '0', per_page: 20 })).items,
  [],
)

const kurang = (s: SesiInstruktur) =>
  [
    !s.mulai_kelas
      ? `Jam ${s.nama_instruktur ?? 'instruktur'} belum dicatat`
      : !s.selesai_kelas && 'Jam selesai belum dicatat',
    s.jumlah_peserta > 0 &&
      s.jumlah_hadir === 0 &&
      `${s.jumlah_peserta} peserta belum ada yang hadir`,
  ]
    .filter(Boolean)
    .join(' · ')

// Where each of today's classes stands with its instructor
function kehadiran(s: SesiInstruktur): { teks: string; kelas: string } {
  if (s.selesai_kelas) return { teks: `Selesai ${jam(s.selesai_kelas)}`, kelas: '' }
  if (s.mulai_kelas)
    return s.terlambat_menit
      ? {
          teks: `Mulai ${jam(s.mulai_kelas)}, terlambat ${s.terlambat_menit} menit`,
          kelas: 'text-warning',
        }
      : { teks: `Mulai ${jam(s.mulai_kelas)}, tepat waktu`, kelas: 'text-success' }
  return jam(s.jam) < jamSekarang()
    ? { teks: 'Belum dicatat', kelas: 'text-error' }
    : { teks: 'Belum mulai', kelas: '' }
}
</script>
