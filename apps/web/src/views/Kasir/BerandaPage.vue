<template>
  <div class="page-header">
    <div>
      <h1 class="page-title">Beranda</h1>
      <p class="page-subtitle">{{ tanggalPanjang() }}</p>
    </div>
    <div class="quick-actions">
      <v-btn :to="{ name: 'kasir.member.create' }" class="new-btn" prepend-icon="mdi-plus">
        Tambah member
      </v-btn>
      <v-btn :to="{ name: 'kasir.aktivasi' }" variant="outlined">Aktivasi</v-btn>
      <v-btn :to="{ name: 'kasir.depositreguler' }" variant="outlined">Deposit reguler</v-btn>
      <v-btn :to="{ name: 'kasir.depositkelas' }" variant="outlined">Deposit kelas</v-btn>
    </div>
  </div>

  <section class="home-section" aria-labelledby="gym-hari-ini">
    <div class="home-head">
      <h2 id="gym-hari-ini">Booking gym hari ini</h2>
      <router-link :to="{ name: 'kasir.presensiGym' }" class="home-link">
        Buka presensi gym
      </router-link>
    </div>
    <v-progress-linear v-if="gym.loading.value" indeterminate />
    <div v-else-if="slots.length" class="tiles">
      <div v-for="s in slots" :key="s.jam" class="tile" :class="{ past: s.lewat }">
        <p class="tile-time cond ma-0">{{ s.jam }}</p>
        <p class="tile-meta">{{ s.booking }} booking · {{ s.hadir }} hadir</p>
      </div>
    </div>
    <p v-else class="home-panel home-empty">Belum ada booking gym hari ini.</p>
  </section>

  <div class="home-grid home-section">
    <section aria-labelledby="kelas-hari-ini">
      <div class="home-head">
        <h2 id="kelas-hari-ini">Kelas hari ini</h2>
        <router-link :to="{ name: 'kasir.presensiKelas' }" class="home-link">
          Presensi kelas
        </router-link>
      </div>
      <div class="home-panel table-wrapper">
        <v-progress-linear v-if="kelas.loading.value" indeterminate />
        <table v-else-if="kelas.data.value.length" class="data-table">
          <thead>
            <tr>
              <th scope="col">Jam</th>
              <th scope="col">Kelas</th>
              <th scope="col">Instruktur</th>
              <th scope="col">Status</th>
              <th scope="col">Peserta</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="k in kelas.data.value" :key="k.id_jadwal_harian">
              <td class="time-cell">{{ jam(k.jam) }}</td>
              <td class="font-weight-bold">{{ k.nama_kelas }}</td>
              <td>{{ k.nama_instruktur ?? '—' }}</td>
              <td>
                <span class="status-badge" :class="statusClass(k.status_jadwal)">
                  {{ k.label_status ?? 'Aktif' }}
                </span>
              </td>
              <td>
                <v-btn
                  v-if="k.jumlah_peserta"
                  size="small"
                  variant="outlined"
                  rounded="lg"
                  @click="sesi = k"
                >
                  {{ k.jumlah_peserta }} member
                </v-btn>
                <span v-else>—</span>
              </td>
            </tr>
          </tbody>
        </table>
        <p v-else class="home-empty">Tidak ada kelas hari ini.</p>
      </div>
    </section>

    <section aria-labelledby="berakhir">
      <div class="home-head">
        <h2 id="berakhir">Berakhir dalam 7 hari</h2>
        <router-link :to="{ name: 'kasir.masaAktif' }" class="home-link">Lihat semua</router-link>
      </div>
      <div class="home-panel">
        <v-progress-linear v-if="expiring.loading.value" indeterminate />
        <ul v-else-if="berakhir.length" class="row-list">
          <li v-for="e in berakhir" :key="e.key">
            <span class="row-main">
              <span class="row-title">{{ e.nama }}</span>
              <span class="row-meta">{{ e.keterangan }}</span>
            </span>
            <router-link
              :to="{ name: e.aksi.route, query: { member: e.id_member } }"
              class="home-link"
            >
              {{ e.aksi.label }}
            </router-link>
          </li>
        </ul>
        <p v-else class="home-empty">Tidak ada masa aktif atau paket yang akan berakhir.</p>
      </div>
    </section>
  </div>

  <PesertaDialog v-model:sesi="sesi" />
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { jadwalHarian, member, presensiGym } from '@/api'
import type { Expiring, JadwalHarian, PresensiGym, SessionStatus } from '@/api/types'
import PesertaDialog, { type Sesi } from '@/components/PesertaDialog.vue'
import { useResource } from '@/composables/useResource'
import { hariIni, jam, tanggal } from '@/lib/format'
import { GYM_BOOKING, SESSION } from '@/lib/status'
import { jamSekarang, tanggalPanjang } from '@/lib/today'

const today = hariIni()
const sesi = ref<Sesi | null>(null)

const gym = useResource<PresensiGym[]>(
  async () => (await presensiGym.list({ tanggal: today, per_page: 100 })).items,
  [],
)
const kelas = useResource<JadwalHarian[]>(() => jadwalHarian.list({ tanggal: today }), [])
const expiring = useResource<Expiring>(() => member.expiring(7), { member: [], paket: [] })

// Today's gym bookings counted per slot
const slots = computed(() => {
  const now = jamSekarang()
  const bySlot = new Map<string, { booking: number; hadir: number }>()
  for (const b of gym.data.value) {
    const slot = jam(b.slot_waktu)
    const count = bySlot.get(slot) ?? { booking: 0, hadir: 0 }
    count.booking++
    if (b.status === GYM_BOOKING.Attended) count.hadir++
    bySlot.set(slot, count)
  }
  const sorted = [...bySlot.entries()].sort(([a], [b]) => a.localeCompare(b))
  // Slots before the one running now are over
  const started = sorted.filter(([slot]) => slot <= now)
  const current = started[started.length - 1]?.[0] ?? ''
  return sorted.map(([slot, c]) => ({ jam: slot, ...c, lewat: slot < current }))
})

const statusClass = (s: SessionStatus) =>
  s === SESSION.Libur
    ? 'status-libur'
    : s === SESSION.Digantikan
      ? 'status-diganti'
      : 'status-active'

// Memberships and class packages that end soon, soonest first
const berakhir = computed(() =>
  [
    ...expiring.data.value.member.map((m) => ({
      key: `m${m.id_member}`,
      id_member: m.id_member,
      nama: m.nama_member,
      sampai: m.masa_aktif,
      keterangan: `${m.member_id} · masa aktif ${m.sudah_berakhir ? 'habis' : 'sampai'} ${tanggal(m.masa_aktif)}`,
      aksi: { label: 'Aktivasi', route: 'kasir.aktivasi' },
    })),
    ...expiring.data.value.paket.map((p) => ({
      key: `p${p.id_deposit_paket}`,
      id_member: p.id_member,
      nama: p.nama_member,
      sampai: p.berlaku_sampai,
      keterangan: `Paket ${p.nama_kelas} · ${p.jumlah_deposit_paket} sesi · sampai ${tanggal(p.berlaku_sampai)}`,
      aksi: { label: 'Deposit kelas', route: 'kasir.depositkelas' },
    })),
  ]
    .sort((a, b) => a.sampai.localeCompare(b.sampai))
    .slice(0, 6),
)
</script>
