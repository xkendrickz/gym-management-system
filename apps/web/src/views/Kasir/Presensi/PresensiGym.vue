<template>
  <div class="page-header">
    <h1 class="page-title">Presensi gym</h1>
    <p class="page-subtitle">
      Booking gym {{ hariTanggal(hariIni()) }}. Presensi hanya bisa dicatat pada tanggal booking.
    </p>
  </div>

  <v-card class="table-card">
    <v-card-text class="pa-6">
      <v-text-field
        v-model="cari"
        aria-label="Cari"
        prepend-inner-icon="mdi-magnify"
        placeholder="Cari nama atau nomor member…"
        variant="outlined"
        density="comfortable"
        class="mb-4"
        style="max-width: 400px"
        hide-details
      />

      <div v-if="loading" class="d-flex justify-center pa-8">
        <v-progress-circular indeterminate color="primary" />
      </div>
      <p v-else-if="slots.length === 0" class="home-empty">
        {{
          cari ? 'Tidak ada booking dengan nama itu hari ini.' : 'Tidak ada booking gym hari ini.'
        }}
      </p>
      <section v-for="s in slots" v-else :key="s.jam" :aria-label="`Slot ${s.jam}`" class="slot">
        <div class="slot-head">
          <h2 class="cond num">{{ s.jam }}</h2>
          <span class="row-meta">{{ s.hadir }} dari {{ s.bookings.length }} hadir</span>
        </div>
        <ul class="row-list">
          <li v-for="b in s.bookings" :key="b.id_booking_gym">
            <span class="row-main">
              <span class="row-title">{{ b.nama_member }}</span>
              <span class="row-meta">{{ b.member_id }}</span>
            </span>
            <span v-if="b.status === GYM_BOOKING.Attended" class="hadir">
              <span class="status-badge status-active">Hadir</span>
              <v-btn
                v-if="b.id_presensi_gym"
                size="small"
                variant="text"
                color="primary"
                prepend-icon="mdi-printer"
                @click="printStruk('gym', b.id_presensi_gym)"
              >
                Struk
              </v-btn>
            </span>
            <v-btn
              v-else
              size="small"
              rounded="lg"
              class="presensi-btn"
              :loading="busy === b.id_booking_gym"
              @click="tanya(b)"
            >
              Hadir
            </v-btn>
          </li>
        </ul>
      </section>
    </v-card-text>
  </v-card>

  <!-- Easy to hit the wrong row, and a check-in can't be undone -->
  <ConfirmDialog
    v-if="target"
    v-model="dialog"
    :title="`Slot ${jam(target.slot_waktu)} belum mulai`"
    confirm-label="Ya, catat hadir"
    :loading="busy === target.id_booking_gym"
    @confirm="presensi(target)"
  >
    <p class="dialog-subtitle">
      {{ target.nama_member }} booking untuk pukul {{ jam(target.slot_waktu) }}, sekarang
      {{ jamSekarang() }}. Catat hadir sekarang?
    </p>
  </ConfirmDialog>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { presensiGym } from '@/api'
import type { PresensiGym as PresensiGymRow } from '@/api/types'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import { usePrint } from '@/composables/usePrint'
import { useAction, useResource } from '@/composables/useResource'
import { hariIni, hariTanggal, jam } from '@/lib/format'
import { GYM_BOOKING } from '@/lib/status'
import { jamSekarang } from '@/lib/today'

const { data: bookings, loading } = useResource(
  async () => (await presensiGym.list({ per_page: 100 })).items,
  [] as PresensiGymRow[],
)
const { busy, act } = useAction()
const { printStruk } = usePrint()

const cari = ref('')

// The day's bookings per slot, narrowed to the name typed
const slots = computed(() => {
  const kata = cari.value.trim().toLowerCase()
  const bySlot = new Map<string, PresensiGymRow[]>()
  for (const b of bookings.value) {
    if (!`${b.nama_member} ${b.member_id}`.toLowerCase().includes(kata)) continue
    const slot = jam(b.slot_waktu)
    bySlot.set(slot, [...(bySlot.get(slot) ?? []), b])
  }
  return [...bySlot].map(([slot, list]) => ({
    jam: slot,
    bookings: list,
    hadir: list.filter((b) => b.status === GYM_BOOKING.Attended).length,
  }))
})

const dialog = ref(false)
const target = ref<PresensiGymRow | null>(null)

/** Members may arrive half an hour early; before that, ask first */
function tanya(b: PresensiGymRow) {
  if (jam(b.slot_waktu) <= jamSekarang(new Date(Date.now() + 30 * 60_000))) return presensi(b)
  target.value = b
  dialog.value = true
}

// FR-ATT-01: check in and stay here for the next member; the receipt is optional
async function presensi(b: PresensiGymRow) {
  await act(
    b.id_booking_gym,
    async () => {
      const { data } = await presensiGym.mark(b.id_booking_gym)
      b.status = GYM_BOOKING.Attended
      b.id_presensi_gym = data.id_presensi_gym
      return `${b.nama_member} hadir.`
    },
    'Gagal mencatat presensi.',
  )
  dialog.value = false
}
</script>

<style scoped>
.slot + .slot {
  margin-top: 24px;
}

.slot-head {
  display: flex;
  align-items: baseline;
  gap: 12px;
  border-bottom: 1px solid rgba(var(--v-border-color), 0.1);
}

.slot-head h2 {
  font-size: 1.75rem;
  font-weight: 800;
  margin: 0;
}

.slot .row-list li {
  padding-inline: 0;
}

.hadir {
  display: flex;
  align-items: center;
  gap: 8px;
}
</style>
