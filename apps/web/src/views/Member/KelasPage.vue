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
            <template v-if="b.oleh_kasir"> · dibooking kasir</template>
          </p>
          <p v-if="b.hari <= today && sekarang < b.batas_batal" class="app-card-meta">
            Bisa dibatalkan sampai {{ jam(b.batas_batal) }}
          </p>
        </div>
        <span v-if="b.status === CLASS_BOOKING.Libur" class="app-chip danger">Libur</span>
        <!-- Cancelling closes the day before (H-1), or minutes after booking -->
        <template v-else-if="sekarang >= b.batas_batal">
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
    <MembershipNotice
      v-if="sessions.length > 0"
      :profile="profile"
      :sampai="sessions[sessions.length - 1]!.hari"
      :loading="profileLoading"
      @reload="loadProfile"
    />
    <v-progress-linear
      v-if="(sessionsLoading && sessions.length === 0) || (profileLoading && !profile)"
      indeterminate
      color="primary"
    />
    <p v-else-if="sessions.length === 0" class="app-empty">Belum ada jadwal kelas.</p>
    <template v-for="day in days" v-else :key="day.hari">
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
            <p v-if="s.sisa_tempat > 0 && bisaIkut(s)" class="app-card-meta">
              Sisa {{ s.sisa_tempat }} tempat
            </p>
          </div>
          <span v-if="s.status_jadwal === SESSION.Libur" class="app-chip danger">Libur</span>
          <span v-else-if="bookedIds.has(s.id_jadwal_harian)" class="app-chip success"
            >Terdaftar</span
          >
          <span v-else-if="sudahMulai(s)" class="app-chip muted">Sudah mulai</span>
          <span v-else-if="s.sisa_tempat === 0" class="app-chip muted">Penuh</span>
          <span v-else-if="profile && !aktifPada(profile, s.hari)" class="app-chip muted">{{
            aktifPada(profile, today) ? 'Lewat masa aktif' : 'Belum aktif'
          }}</span>
          <v-btn
            v-else
            class="presensi-btn"
            :loading="busy === `book-${s.id_jadwal_harian}`"
            @click="tanya(s)"
          >
            Booking
          </v-btn>
        </div>
      </div>
    </template>

    <!-- Booking takes the money at once, so show the price first -->
    <ConfirmDialog
      v-if="target"
      v-model="dialog"
      :title="`Booking ${target.nama_kelas}?`"
      :confirm-label="halangan ? undefined : 'Ya, booking'"
      :loading="busy === `book-${target.id_jadwal_harian}`"
      @confirm="book(target)"
    >
      <InfoRow label="Waktu" :value="`${hariTanggal(target.hari)} ${jam(target.jam)}`" />
      <InfoRow label="Instruktur" :value="target.nama_instruktur ?? '—'" />
      <v-alert v-if="halangan" type="warning" variant="tonal" density="compact" class="mt-4">
        {{ halangan }}
      </v-alert>
      <template v-else>
        <template v-if="paket">
          <InfoRow label="Bayar dengan" :value="`1 sesi paket ${paket.nama_kelas}`" />
          <InfoRow
            label="Sisa paket sesudahnya"
            :value="`${paket.jumlah_deposit_paket - 1} sesi`"
          />
        </template>
        <template v-else-if="profile">
          <InfoRow label="Bayar dengan" :value="`Deposit ${rupiah(target.tarif)}`" />
          <InfoRow
            label="Sisa deposit sesudahnya"
            :value="rupiah(profile.sisa_deposit_reguler - target.tarif)"
          />
        </template>
        <v-alert
          v-if="target.hari <= today"
          type="warning"
          variant="tonal"
          density="compact"
          class="mt-4"
        >
          Kelas ini hari ini. Booking hanya bisa dibatalkan dalam 10 menit setelah booking, sebelum
          kelas mulai.
        </v-alert>
        <p v-else class="dialog-subtitle pt-4">
          Booking bisa dibatalkan paling lambat sehari sebelum kelas.
        </p>
      </template>
    </ConfirmDialog>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { booking, jadwalHarian, me } from '@/api'
import { useAction, useResource } from '@/composables/useResource'
import { useSekarang } from '@/composables/useSekarang'
import { hariIni, hariTanggal, jam, rupiah, tanggal } from '@/lib/format'
import { CLASS_BOOKING, SESSION } from '@/lib/status'
import { aktifPada, paketUntuk } from '@/lib/membership'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import InfoRow from '@/components/InfoRow.vue'
import MembershipNotice from '@/components/MembershipNotice.vue'
import type { BookingKelas, JadwalHarian, ProfileMember } from '@/api/types'

// FR-SCH-04, FR-BKG-03, FR-BKG-04: the week's sessions, book with paket or
// deposit, cancel by H-1 or within minutes of booking
const { busy, act } = useAction()

const {
  data: profile,
  loading: profileLoading,
  load: loadProfile,
} = useResource<ProfileMember | null>(me.member, null)
const {
  data: sessions,
  loading: sessionsLoading,
  load: loadSessions,
} = useResource<JadwalHarian[]>(() => jadwalHarian.list(), [])
const {
  data: bookings,
  loading: bookingsLoading,
  load: loadBookings,
} = useResource<BookingKelas[]>(me.bookingKelas, [])

const today = hariIni()
const sekarang = useSekarang()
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
const sudahMulai = (s: JadwalHarian) => `${s.hari} ${jam(s.jam)}` <= sekarang.value

/** Places left only matter while the class can still be joined */
const bisaIkut = (s: JadwalHarian) => s.status_jadwal !== SESSION.Libur && !sudahMulai(s)

const dialog = ref(false)
const target = ref<JadwalHarian | null>(null)

// What pays for the class: a package, or else the deposit
const paket = computed(() => target.value && paketUntuk(profile.value, target.value))

/** Why the member can't book this class, if so */
const halangan = computed(() => {
  const s = target.value
  const p = profile.value
  if (!s || !p) return ''
  if (!aktifPada(p, s.hari))
    return 'Membership Anda tidak aktif pada tanggal kelas ini. Aktifkan atau perpanjang di kasir.'
  if (!paket.value && p.sisa_deposit_reguler < s.tarif)
    return `Deposit Anda ${rupiah(p.sisa_deposit_reguler)}, sedangkan kelas ini ${rupiah(s.tarif)}. Tambah deposit di kasir.`
  return ''
})

async function tanya(s: JadwalHarian) {
  // The kasir may have topped up or activated since this screen opened
  await loadProfile()
  target.value = s
  dialog.value = true
}

/** After a booking or a cancel: the balance and the places left change too */
const reload = () => Promise.all([loadBookings(), loadProfile(), loadSessions()])

async function book(s: JadwalHarian) {
  await act(
    `book-${s.id_jadwal_harian}`,
    async () => {
      return (await booking.bookKelas(s.id_jadwal_harian)).message
    },
    'Gagal booking kelas.',
  )
  dialog.value = false
  // Also after a refusal: the class may have filled up meanwhile
  await reload()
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
  if (ok) await reload()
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
