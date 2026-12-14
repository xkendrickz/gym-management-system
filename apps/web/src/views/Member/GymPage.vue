<template>
  <div>
    <p class="app-section-title">Pilih tanggal</p>
    <div class="date-strip">
      <button
        v-for="d in dates"
        :key="d"
        type="button"
        class="date-chip"
        :class="{ active: d === tanggalDipilih }"
        @click="tanggalDipilih = d"
      >
        {{ hariTanggal(d) }}
      </button>
    </div>

    <p class="app-section-title">Slot gym</p>
    <v-progress-linear v-if="slotsLoading" indeterminate color="primary" />
    <div v-else class="slot-grid">
      <button
        v-for="slot in slots"
        :key="slot.slot_waktu"
        type="button"
        class="slot"
        :disabled="!slot.tersedia || bookedOn(tanggalDipilih) || busy !== null"
        @click="book(slot.slot_waktu)"
      >
        <span class="slot-time">{{ jam(slot.slot_waktu) }}</span>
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

    <p class="app-section-title">Booking gym saya</p>
    <v-progress-linear v-if="bookingsLoading" indeterminate color="primary" />
    <p v-else-if="upcoming.length === 0" class="app-empty">Belum ada booking gym.</p>
    <div v-for="b in upcoming" :key="b.id_booking_gym" class="app-card">
      <div class="app-card-row">
        <div>
          <p class="app-card-title">{{ hariTanggal(b.tanggal) }}</p>
          <p class="app-card-meta">Slot {{ jam(b.slot_waktu) }}</p>
        </div>
        <v-btn
          size="small"
          variant="outlined"
          color="red"
          rounded="lg"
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
import api from '@/lib/axios'
import { useAction, useResource } from '@/composables/useApp'
import { hariIni, hariTanggal, jam } from '@/lib/format'
import { GYM_BOOKING } from '@/lib/status'
import type { BookingGym, Envelope, GymSlot } from '@/api/types'

// FR-BKG-01, FR-BKG-02: one gym slot a day, up to a week ahead, cancel by H-1
const { busy, act } = useAction()

const dates = Array.from({ length: 7 }, (_, i) => hariIni(i))
const tanggalDipilih = ref(dates[0]!)

const {
  data: slots,
  loading: slotsLoading,
  load: loadSlots,
} = useResource<GymSlot[]>(
  async () =>
    (
      await api.get<Envelope<GymSlot[]>>('/bookingGym/slots', {
        params: { tanggal: tanggalDipilih.value },
      })
    ).data.data,
  [],
)
watch(tanggalDipilih, loadSlots)

const {
  data: bookings,
  loading: bookingsLoading,
  load: loadBookings,
} = useResource<BookingGym[]>(
  async () => (await api.get<Envelope<BookingGym[]>>('/me/bookingGym')).data.data,
  [],
)

const today = hariIni()
const upcoming = computed(() =>
  bookings.value
    .filter((b) => b.tanggal >= today && b.status === GYM_BOOKING.Booked)
    .sort((a, b) => `${a.tanggal} ${a.slot_waktu}`.localeCompare(`${b.tanggal} ${b.slot_waktu}`)),
)
const bookedOn = (d: string) => upcoming.value.some((b) => b.tanggal === d)

async function book(slot: string) {
  const ok = await act(
    `book-${slot}`,
    async () => {
      const res = await api.post<Envelope<BookingGym>>('/bookingGym', {
        tanggal: tanggalDipilih.value,
        slot_waktu: slot,
      })
      return res.data.message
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
      const res = await api.delete<Envelope<BookingGym>>(`/bookingGym/${b.id_booking_gym}`)
      return res.data.message
    },
    'Gagal membatalkan booking.',
  )
  if (ok) await Promise.all([loadBookings(), loadSlots()])
}
</script>

<style scoped>
.date-strip {
  display: flex;
  gap: 8px;
  overflow-x: auto;
  padding-bottom: 4px;
}

.date-chip {
  flex: 0 0 auto;
  padding: 8px 14px;
  border-radius: 12px;
  background: rgb(var(--v-theme-surface));
  border: 1px solid rgba(var(--v-border-color), 0.08);
  color: rgb(var(--v-theme-soft));
  font-size: 0.8rem;
  white-space: nowrap;
}

.date-chip.active {
  background: rgba(var(--v-theme-primary), 0.18);
  border-color: rgb(var(--v-theme-primary));
  color: rgb(var(--v-theme-primary-lighten-1));
}

.slot-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(96px, 1fr));
  gap: 8px;
}

.slot {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 12px 6px;
  border-radius: 12px;
  background: rgb(var(--v-theme-surface));
  border: 1px solid rgba(var(--v-theme-primary), 0.35);
  color: rgb(var(--v-theme-on-surface));
}

.slot:disabled {
  opacity: 0.4;
  border-color: rgba(var(--v-border-color), 0.08);
}

.slot-time {
  font-weight: 700;
  font-size: 1rem;
}

.slot-meta {
  font-size: 0.7rem;
  color: rgb(var(--v-theme-muted));
}
</style>
