<template>
  <div>
    <h2 class="app-section-title">Pilih tanggal</h2>
    <div class="date-strip" role="group" aria-label="Tanggal">
      <button
        v-for="d in dates"
        :key="d"
        type="button"
        class="date-chip"
        :class="{ active: d === tanggalDipilih }"
        :aria-pressed="d === tanggalDipilih"
        :aria-label="hariTanggal(d)"
        @click="tanggalDipilih = d"
      >
        <span class="date-day">{{ hariPendek(d).hari }}</span>
        <span class="date-num cond num">{{ hariPendek(d).tanggal }}</span>
      </button>
    </div>

    <h2 class="app-section-title">Slot gym</h2>
    <MembershipNotice
      :profile="profile"
      :sampai="dates[dates.length - 1]!"
      :loading="profileLoading"
      @reload="loadProfile"
    />
    <v-progress-linear v-if="slotsLoading" indeterminate color="primary" />
    <div v-else class="slot-grid">
      <button
        v-for="slot in slots"
        :key="slot.slot_waktu"
        type="button"
        class="slot"
        :disabled="
          !slot.tersedia || bookedOn(tanggalDipilih) || !aktif(tanggalDipilih) || busy !== null
        "
        @click="book(slot.slot_waktu)"
      >
        <span class="slot-time cond num">{{ jam(slot.slot_waktu) }}</span>
        <span class="slot-meta">{{
          slot.tersedia
            ? `${slot.kapasitas - slot.terisi} tempat`
            : slot.terisi >= slot.kapasitas
              ? 'Penuh'
              : 'Tutup'
        }}</span>
      </button>
    </div>
    <p v-if="bookedOn(tanggalDipilih)" class="app-card-meta mt-2">
      Anda sudah booking gym pada tanggal ini. Satu booking per hari.
    </p>

    <h2 class="app-section-title">Booking gym saya</h2>
    <v-progress-linear v-if="bookingsLoading" indeterminate color="primary" />
    <p v-else-if="upcoming.length === 0" class="app-empty">Belum ada booking gym.</p>
    <div v-for="b in upcoming" :key="b.id_booking_gym" class="app-card">
      <div class="app-card-row">
        <div>
          <p class="app-card-title">{{ hariTanggal(b.tanggal) }}</p>
          <p class="app-card-meta">
            Slot {{ jam(b.slot_waktu) }}<template v-if="b.oleh_kasir"> · dibooking kasir</template>
          </p>
        </div>
        <span v-if="b.status === GYM_BOOKING.Attended" class="app-chip success">Hadir</span>
        <!-- Cancelling closes the day before (H-1) -->
        <span v-else-if="b.tanggal <= today" class="app-chip muted">Hari ini</span>
        <v-btn
          v-else
          size="small"
          variant="outlined"
          color="error"
          :loading="busy === `batal-${b.id_booking_gym}`"
          @click="cancel(b)"
        >
          Batal
        </v-btn>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { booking, me } from '@/api'
import { useAction, useResource } from '@/composables/useResource'
import { hariIni, hariTanggal, jam } from '@/lib/format'
import { GYM_BOOKING } from '@/lib/status'
import { hariPendek } from '@/lib/today'
import { aktifPada } from '@/lib/membership'
import MembershipNotice from '@/components/MembershipNotice.vue'
import type { BookingGym, GymSlot, ProfileMember } from '@/api/types'

// FR-BKG-01, FR-BKG-02: one gym slot a day, up to a week ahead, cancel by H-1
const { busy, act } = useAction()

const dates = Array.from({ length: 7 }, (_, i) => hariIni(i))
const tanggalDipilih = ref(dates[0]!)

const {
  data: slots,
  loading: slotsLoading,
  load: loadSlots,
} = useResource<GymSlot[]>(async () => booking.gymSlots(tanggalDipilih.value), [])
watch(tanggalDipilih, loadSlots)

const {
  data: bookings,
  loading: bookingsLoading,
  load: loadBookings,
} = useResource<BookingGym[]>(me.bookingGym, [])

const {
  data: profile,
  loading: profileLoading,
  load: loadProfile,
} = useResource<ProfileMember | null>(me.member, null)
const aktif = (hari: string) => !profile.value || aktifPada(profile.value, hari)

const today = hariIni()
const upcoming = computed(() =>
  bookings.value
    .filter((b) => b.tanggal >= today && b.status !== GYM_BOOKING.Cancelled)
    .sort((a, b) => `${a.tanggal} ${a.slot_waktu}`.localeCompare(`${b.tanggal} ${b.slot_waktu}`)),
)
const bookedOn = (d: string) => upcoming.value.some((b) => b.tanggal === d)

async function book(slot: string) {
  const ok = await act(
    `book-${slot}`,
    async () => {
      return (await booking.bookGym({ tanggal: tanggalDipilih.value, slot_waktu: slot })).message
    },
    'Gagal booking gym.',
  )
  if (ok) await Promise.all([loadBookings(), loadSlots()])
}

async function cancel(b: BookingGym) {
  if (!window.confirm(`Batalkan booking gym ${hariTanggal(b.tanggal)} ${jam(b.slot_waktu)}?`))
    return
  const ok = await act(
    `batal-${b.id_booking_gym}`,
    async () => {
      return (await booking.cancelGym(b.id_booking_gym)).message
    },
    'Gagal membatalkan booking.',
  )
  if (ok) await Promise.all([loadBookings(), loadSlots()])
}
</script>

<style scoped>
.date-strip {
  display: flex;
  gap: 6px;
  overflow-x: auto;
  padding-bottom: 4px;
  overscroll-behavior-x: contain;
}

.date-chip {
  flex: 1 0 52px;
  min-height: 60px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  border: 0;
  border-radius: 10px;
  background: rgb(var(--v-theme-surface));
  color: rgb(var(--v-theme-on-surface));
}

.date-chip:hover {
  background: rgb(var(--v-theme-surface-bright));
}

.date-chip.active {
  background: rgb(var(--v-theme-secondary));
  color: rgb(var(--v-theme-on-secondary));
}

.date-day {
  font-size: 0.75rem;
}

.date-num {
  font-size: 1.5rem;
  font-weight: 800;
  line-height: 1.1;
}

.slot-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
  gap: 8px;
}

.slot {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  padding: 12px 14px;
  border-radius: 10px;
  background: rgb(var(--v-theme-surface));
  border: 1px solid rgba(var(--v-theme-primary), 0.5);
  color: rgb(var(--v-theme-on-surface));
  text-align: left;
}

.slot:not(:disabled):hover {
  background: rgba(var(--v-theme-primary), 0.12);
}

.slot:disabled {
  background: rgb(var(--v-theme-rail));
  border-color: transparent;
  color: rgb(var(--v-theme-subtle));
}

.slot-time {
  font-weight: 700;
  font-size: 1.75rem;
  line-height: 1;
}

.slot-meta {
  font-size: 0.8125rem;
  margin-top: 6px;
  color: rgb(var(--v-theme-muted));
}
</style>
