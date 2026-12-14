<template>
  <div>
    <div v-if="profile" class="app-card summary">
      <div>
        <p class="app-card-meta">Deposit reguler</p>
        <p class="app-card-title">{{ rupiah(profile.sisa_deposit_reguler) }}</p>
      </div>
      <div class="text-right">
        <p class="app-card-meta">Aktif sampai</p>
        <p class="app-card-title">
          {{ profile.masa_aktif ? tanggal(profile.masa_aktif) : 'Belum aktif' }}
        </p>
      </div>
    </div>

    <p class="app-section-title">Kelas yang saya booking</p>
    <v-progress-linear v-if="bookingsLoading" indeterminate color="primary" />
    <p v-else-if="upcoming.length === 0" class="app-empty">Belum ada booking kelas.</p>
    <div v-for="b in upcoming" :key="b.id_booking_kelas" class="app-card">
      <div class="app-card-row">
        <div>
          <p class="app-card-title">{{ b.nama_kelas }}</p>
          <p class="app-card-meta">
            {{ hariTanggal(b.hari) }} · {{ jam(b.jam) }} · {{ b.nama_instruktur ?? '—' }}
          </p>
          <p class="app-card-meta">
            {{ b.no_booking }} · {{ b.jenis === 'paket' ? 'Paket' : rupiah(b.harga) }}
          </p>
        </div>
        <span v-if="b.status === CLASS_BOOKING.Libur" class="app-chip danger">Libur</span>
        <v-btn
          v-else
          size="small"
          variant="outlined"
          color="red"
          rounded="lg"
          :loading="busy === `batal-${b.id_booking_kelas}`"
          @click="cancel(b)"
        >
          Batal
        </v-btn>
      </div>
    </div>

    <p class="app-section-title">Jadwal 7 hari ke depan</p>
    <v-progress-linear v-if="sessionsLoading" indeterminate color="primary" />
    <p v-else-if="sessions.length === 0" class="app-empty">Belum ada jadwal kelas.</p>
    <template v-for="day in days" :key="day.hari">
      <p class="day-label">{{ hariTanggal(day.hari) }}</p>
      <div v-for="s in day.sessions" :key="s.id_jadwal_harian" class="app-card">
        <div class="app-card-row">
          <div>
            <p class="app-card-title">{{ s.nama_kelas }}</p>
            <p class="app-card-meta">
              {{ jam(s.jam) }} · {{ s.nama_instruktur ?? '—' }}
              <template v-if="s.status_jadwal === SESSION.Digantikan"> (pengganti)</template>
            </p>
            <p class="app-card-meta">{{ rupiah(s.tarif) }} atau 1 sesi paket</p>
          </div>
          <span v-if="s.status_jadwal === SESSION.Libur" class="app-chip danger">Libur</span>
          <span v-else-if="bookedIds.has(s.id_jadwal_harian)" class="app-chip success"
            >Terdaftar</span
          >
          <v-btn
            v-else
            size="small"
            rounded="lg"
            class="presensi-btn"
            :loading="busy === `book-${s.id_jadwal_harian}`"
            @click="book(s)"
          >
            Booking
          </v-btn>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import api from '@/lib/axios'
import { useAction, useResource } from '@/composables/useApp'
import { hariIni, hariTanggal, jam, rupiah, tanggal } from '@/lib/format'
import { CLASS_BOOKING, SESSION } from '@/lib/status'
import type { BookingKelas, Envelope, JadwalHarian, ProfileMember } from '@/api/types'

// FR-SCH-04, FR-BKG-03, FR-BKG-04: the week's sessions, book with paket or deposit, cancel by H-1
const { busy, act } = useAction()

const { data: profile, load: loadProfile } = useResource<ProfileMember | null>(
  async () => (await api.get<Envelope<ProfileMember>>('/me/member')).data.data,
  null,
)
const { data: sessions, loading: sessionsLoading } = useResource<JadwalHarian[]>(
  async () => (await api.get<Envelope<JadwalHarian[]>>('/jadwalHarian')).data.data,
  [],
)
const {
  data: bookings,
  loading: bookingsLoading,
  load: loadBookings,
} = useResource<BookingKelas[]>(
  async () => (await api.get<Envelope<BookingKelas[]>>('/me/bookingKelas')).data.data,
  [],
)

const today = hariIni()
const holding: number[] = [CLASS_BOOKING.Booked, CLASS_BOOKING.Libur]
const upcoming = computed(() =>
  bookings.value
    .filter((b) => b.hari >= today && holding.includes(b.status))
    .sort((a, b) => `${a.hari} ${a.jam}`.localeCompare(`${b.hari} ${b.jam}`)),
)
const bookedIds = computed(() => new Set(upcoming.value.map((b) => b.id_jadwal_harian)))

const days = computed(() => {
  const byDay = new Map<string, JadwalHarian[]>()
  for (const s of sessions.value) {
    const list = byDay.get(s.hari) ?? []
    list.push(s)
    byDay.set(s.hari, list)
  }
  return [...byDay].map(([hari, list]) => ({ hari, sessions: list }))
})

async function book(s: JadwalHarian) {
  const ok = await act(
    `book-${s.id_jadwal_harian}`,
    async () => {
      const res = await api.post<Envelope<BookingKelas>>('/bookingKelas', {
        id_jadwal_harian: s.id_jadwal_harian,
      })
      return res.data.message
    },
    'Gagal booking kelas.',
  )
  if (ok) await Promise.all([loadBookings(), loadProfile()])
}

async function cancel(b: BookingKelas) {
  if (!window.confirm(`Batalkan booking ${b.nama_kelas} ${hariTanggal(b.hari)}?`)) return
  const ok = await act(
    `batal-${b.id_booking_kelas}`,
    async () => {
      const res = await api.delete<Envelope<null>>(`/bookingKelas/${b.id_booking_kelas}`)
      return res.data.message
    },
    'Gagal membatalkan booking.',
  )
  if (ok) await Promise.all([loadBookings(), loadProfile()])
}
</script>

<style scoped>
.summary {
  display: flex;
  justify-content: space-between;
  background: linear-gradient(135deg, rgba(var(--v-theme-primary), 0.18), rgba(234, 88, 12, 0.06));
  border-color: rgba(var(--v-theme-primary), 0.25);
}

.day-label {
  font-size: 0.85rem;
  font-weight: 600;
  color: rgb(var(--v-theme-primary-lighten-1));
  margin: 14px 0 8px;
}
</style>
