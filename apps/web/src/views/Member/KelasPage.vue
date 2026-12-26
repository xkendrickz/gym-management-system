<template>
  <div>
    <div v-if="profile" class="app-card summary">
      <div>
        <p class="app-card-meta">Deposit reguler</p>
        <p class="app-card-title num">{{ rupiah(profile.sisa_deposit_reguler) }}</p>
      </div>
      <div class="text-right">
        <p class="app-card-meta">Aktif sampai</p>
        <p class="app-card-title num">
          {{ profile.masa_aktif ? tanggal(profile.masa_aktif) : 'Belum aktif' }}
        </p>
      </div>
    </div>

    <h2 class="app-section-title">Kelas yang saya booking</h2>
    <v-progress-linear v-if="bookingsLoading" indeterminate color="primary" />
    <p v-else-if="upcoming.length === 0" class="app-empty">
      Belum ada booking kelas. Pilih kelas dari jadwal di bawah.
    </p>
    <div
      v-for="(b, i) in upcoming"
      :key="b.id_booking_kelas"
      class="app-card"
      :class="{ next: i === 0 && b.status !== CLASS_BOOKING.Libur }"
    >
      <div class="app-card-row">
        <div>
          <p v-if="i === 0" class="next-label">Booking berikutnya · {{ hariTanggal(b.hari) }}</p>
          <p v-if="i === 0" class="next-time cond num">{{ jam(b.jam) }}</p>
          <p class="app-card-title">{{ b.nama_kelas }}</p>
          <p class="app-card-meta">
            <template v-if="i > 0">{{ hariTanggal(b.hari) }} · {{ jam(b.jam) }} · </template
            >{{ b.nama_instruktur ?? '—' }}
          </p>
          <p class="app-card-meta">
            {{ b.no_booking }} · {{ b.jenis === 'paket' ? 'Paket' : rupiah(b.harga) }}
          </p>
        </div>
        <span v-if="b.status === CLASS_BOOKING.Libur" class="app-chip danger">Libur</span>
        <!-- Cancelling closes the day before (H-1) -->
        <template v-else-if="b.hari <= today">
          <span v-if="i > 0" class="app-chip muted">Hari ini</span>
        </template>
        <v-btn
          v-else
          size="small"
          variant="outlined"
          :color="i === 0 ? undefined : 'error'"
          :loading="busy === `batal-${b.id_booking_kelas}`"
          @click="cancel(b)"
        >
          Batal
        </v-btn>
      </div>
    </div>

    <h2 class="app-section-title">Jadwal 7 hari ke depan</h2>
    <v-progress-linear v-if="sessionsLoading" indeterminate color="primary" />
    <p v-else-if="sessions.length === 0" class="app-empty">Belum ada jadwal kelas.</p>
    <template v-for="day in days" :key="day.hari">
      <h3 class="app-day">{{ hariTanggal(day.hari) }}</h3>
      <div v-for="s in day.sessions" :key="s.id_jadwal_harian" class="app-card">
        <div class="app-card-row">
          <span class="app-time">{{ jam(s.jam) }}</span>
          <div>
            <p class="app-card-title">{{ s.nama_kelas }}</p>
            <p class="app-card-meta">
              {{ s.nama_instruktur ?? '—' }}
              <template v-if="s.status_jadwal === SESSION.Digantikan"> (pengganti)</template>
            </p>
            <p class="app-card-meta">{{ rupiah(s.tarif) }} / 1 sesi paket</p>
          </div>
          <span v-if="s.status_jadwal === SESSION.Libur" class="app-chip danger">Libur</span>
          <span v-else-if="bookedIds.has(s.id_jadwal_harian)" class="app-chip success"
            >Terdaftar</span
          >
          <span v-else-if="sudahMulai(s)" class="app-chip muted">Sudah mulai</span>
          <v-btn
            v-else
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
import { booking, jadwalHarian, me } from '@/api'
import { useAction, useResource } from '@/composables/useResource'
import { hariIni, hariTanggal, jam, rupiah, tanggal } from '@/lib/format'
import { CLASS_BOOKING, SESSION } from '@/lib/status'
import { jamSekarang } from '@/lib/today'
import type { BookingKelas, JadwalHarian, ProfileMember } from '@/api/types'

// FR-SCH-04, FR-BKG-03, FR-BKG-04: the week's sessions, book with paket or deposit, cancel by H-1
const { busy, act } = useAction()

const { data: profile, load: loadProfile } = useResource<ProfileMember | null>(me.member, null)
const { data: sessions, loading: sessionsLoading } = useResource<JadwalHarian[]>(
  () => jadwalHarian.list(),
  [],
)
const {
  data: bookings,
  loading: bookingsLoading,
  load: loadBookings,
} = useResource<BookingKelas[]>(me.bookingKelas, [])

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

/** Whether a session has started, so it can no longer be booked */
const sudahMulai = (s: JadwalHarian) => `${s.hari} ${jam(s.jam)}` <= `${today} ${jamSekarang()}`

async function book(s: JadwalHarian) {
  const ok = await act(
    `book-${s.id_jadwal_harian}`,
    async () => {
      return (await booking.bookKelas(s.id_jadwal_harian)).message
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
      return (await booking.cancelKelas(b.id_booking_kelas)).message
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
}

.app-card.next {
  background: rgb(var(--v-theme-primary));
  color: rgb(var(--v-theme-on-primary));
}

.next .app-card-title,
.next .app-card-meta {
  color: rgb(var(--v-theme-on-primary));
}

.next-label {
  font-size: 0.875rem;
  font-weight: 600;
  margin: 0;
}

.next-time {
  font-size: 3.5rem;
  font-weight: 800;
  line-height: 0.95;
  margin: 2px 0 4px;
}
</style>
