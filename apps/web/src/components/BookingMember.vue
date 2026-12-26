<template>
  <section class="mt-8" aria-labelledby="booking-member">
    <div class="home-head">
      <h2 id="booking-member">Booking</h2>
      <div class="quick-actions">
        <v-btn size="small" variant="outlined" prepend-icon="mdi-dumbbell" @click="buka('gym')">
          Booking gym
        </v-btn>
        <v-btn
          size="small"
          variant="outlined"
          prepend-icon="mdi-calendar-star"
          @click="buka('kelas')"
        >
          Booking kelas
        </v-btn>
      </div>
    </div>

    <v-progress-linear v-if="loading && !daftar.length" indeterminate />
    <p v-else-if="!daftar.length" class="home-panel home-empty">Belum ada booking mendatang.</p>
    <ul v-else class="home-panel row-list">
      <li v-for="b in daftar" :key="b.key">
        <span class="row-main">
          <span class="row-title">{{ b.nama }}</span>
          <span class="row-meta">{{ b.waktu }}</span>
        </span>
        <span v-if="b.chip" class="app-chip" :class="b.chip.kelas">{{ b.chip.teks }}</span>
        <v-btn
          v-if="b.hadir"
          size="small"
          class="presensi-btn"
          :loading="busy === `hadir-${b.id}`"
          @click="hadir(b.id)"
        >
          Catat hadir
        </v-btn>
        <v-btn
          v-if="b.bisaBatal"
          size="small"
          variant="text"
          color="error"
          :aria-label="`Batalkan ${b.nama} ${b.waktu}`"
          @click="tanyaBatal(b)"
        >
          Batalkan
        </v-btn>
      </li>
    </ul>

    <ConfirmDialog
      v-model="dialogGym"
      title="Booking gym"
      confirm-label="Booking"
      :loading="busy === 'gym'"
      @confirm="bookGym"
    >
      <label class="field-label" for="f-tanggal-gym">Tanggal</label>
      <v-select id="f-tanggal-gym" v-model="tgl" :items="tanggalGym" />
      <label class="field-label" for="f-slot-gym">Slot</label>
      <v-select
        id="f-slot-gym"
        v-model="slot"
        :items="pilihanSlot"
        placeholder="Pilih slot"
        no-data-text="Tidak ada slot yang masih buka."
        :error-messages="error"
      />
    </ConfirmDialog>

    <ConfirmDialog
      v-model="dialogKelas"
      title="Booking kelas"
      confirm-label="Booking"
      :loading="busy === 'kelas'"
      @confirm="bookKelas"
    >
      <label class="field-label" for="f-sesi">Kelas</label>
      <v-autocomplete
        id="f-sesi"
        v-model="idSesi"
        :items="pilihanSesi"
        placeholder="Cari kelas atau hari"
        no-data-text="Tidak ada kelas yang bisa dibooking."
        :error-messages="error"
      />
      <template v-if="sesi">
        <InfoRow label="Instruktur" :value="sesi.nama_instruktur ?? '—'" />
        <template v-if="paket">
          <InfoRow label="Bayar dengan" :value="`1 sesi paket ${paket.nama_kelas}`" />
          <InfoRow
            label="Sisa paket sesudahnya"
            :value="`${paket.jumlah_deposit_paket - 1} sesi`"
          />
        </template>
        <template v-else>
          <InfoRow label="Bayar dengan" :value="`Deposit ${rupiah(sesi.tarif)}`" />
          <InfoRow label="Deposit sekarang" :value="rupiah(member.sisa_deposit_reguler)" />
        </template>
      </template>
    </ConfirmDialog>

    <ConfirmDialog
      v-if="dibatalkan"
      v-model="dialogBatal"
      :title="`Batalkan booking ${dibatalkan.nama}?`"
      confirm-label="Ya, batalkan"
      danger
      :loading="busy === 'batal'"
      @confirm="batalkan(dibatalkan)"
    >
      <InfoRow label="Waktu" :value="dibatalkan.waktu" />
      <p v-if="dibatalkan.jenis === 'kelas'" class="dialog-subtitle pt-4">
        Deposit atau sesi paketnya dikembalikan ke member.
      </p>
    </ConfirmDialog>
  </section>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { booking, jadwalHarian, member as memberApi, presensiGym } from '@/api'
import type { BookingKelas, Data, GymSlot, JadwalHarian } from '@/api/types'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import InfoRow from '@/components/InfoRow.vue'
import type { MemberDetail } from '@/composables/useMemberTerpilih'
import { useAction, useResource } from '@/composables/useResource'
import { useSekarang } from '@/composables/useSekarang'
import { hariIni, hariTanggal, jam, rupiah } from '@/lib/format'
import { paketUntuk } from '@/lib/membership'
import { CLASS_BOOKING, GYM_BOOKING, SESSION } from '@/lib/status'

// FR-BKG-05: the kasir books for a member at the desk, who has no phone at
// hand or walked in. `ubah` asks the page to read the balance again.
const props = defineProps<{ member: MemberDetail }>()
const emit = defineEmits<{ ubah: [] }>()

const sekarang = useSekarang()
const { busy, act } = useAction()
const { data, loading, load } = useResource<Data<'member.booking'>>(
  () => memberApi.booking(props.member.id_member),
  { gym: [], kelas: [] },
)

interface Baris {
  key: string
  jenis: 'gym' | 'kelas'
  id: number
  nama: string
  waktu: string
  urut: string
  bisaBatal: boolean
  hadir?: boolean
  chip?: { teks: string; kelas: string }
}

const bisaBatal = (b: BookingKelas) =>
  b.status === CLASS_BOOKING.Booked && sekarang.value < b.batas_batal

const daftar = computed<Baris[]>(() => {
  const today = hariIni()
  return [
    ...data.value.gym.map((b) => ({
      key: `gym-${b.id_booking_gym}`,
      jenis: 'gym' as const,
      id: b.id_booking_gym,
      nama: 'Gym',
      waktu: `${hariTanggal(b.tanggal)} slot ${jam(b.slot_waktu)}`,
      urut: `${b.tanggal} ${b.slot_waktu}`,
      bisaBatal: b.status === GYM_BOOKING.Booked && b.tanggal > today,
      hadir: b.status === GYM_BOOKING.Booked && b.tanggal === today,
      chip: b.status === GYM_BOOKING.Attended ? { teks: 'Hadir', kelas: 'success' } : undefined,
    })),
    ...data.value.kelas.map((b) => ({
      key: `kelas-${b.id_booking_kelas}`,
      jenis: 'kelas' as const,
      id: b.id_booking_kelas,
      nama: b.nama_kelas,
      waktu: `${hariTanggal(b.hari)} ${jam(b.jam)} · ${b.jenis === 'paket' ? 'Paket' : rupiah(b.harga)}`,
      urut: `${b.hari} ${b.jam}`,
      bisaBatal: bisaBatal(b),
      chip: b.status === CLASS_BOOKING.Libur ? { teks: 'Libur', kelas: 'danger' } : undefined,
    })),
  ].sort((a, b) => a.urut.localeCompare(b.urut))
})

const error = ref('')
const dialogGym = ref(false)
const dialogKelas = ref(false)

// Gym: a slot that is running stays open for a walk-in
const tanggalGym = Array.from({ length: 7 }, (_, i) => ({
  title: i === 0 ? `Hari ini, ${hariTanggal(hariIni())}` : hariTanggal(hariIni(i)),
  value: hariIni(i),
}))
const tgl = ref(hariIni())
const slot = ref<string | null>(null)
const slots = ref<GymSlot[]>([])
const pilihanSlot = computed(() =>
  slots.value
    .filter((s) => s.tersedia)
    .map((s) => ({
      title: `${jam(s.slot_waktu)} · sisa ${s.kapasitas - s.terisi} tempat`,
      value: s.slot_waktu,
    })),
)

async function muatSlot() {
  slot.value = null
  const hasil = await booking.gymSlots(tgl.value).catch(() => [])
  slots.value = hasil
}
watch(tgl, muatSlot)

// Classes: those of the coming week that still have a place
const sesiMinggu = ref<JadwalHarian[]>([])
const idSesi = ref<number | null>(null)
const pilihanSesi = computed(() =>
  sesiMinggu.value
    .filter(
      (s) =>
        s.status_jadwal !== SESSION.Libur &&
        s.sisa_tempat > 0 &&
        `${s.hari} ${jam(s.jam)}` > sekarang.value,
    )
    .map((s) => ({
      title: `${s.nama_kelas} · ${hariTanggal(s.hari)} ${jam(s.jam)} · sisa ${s.sisa_tempat}`,
      value: s.id_jadwal_harian,
    })),
)
const sesi = computed(() => sesiMinggu.value.find((s) => s.id_jadwal_harian === idSesi.value))
const paket = computed(() => sesi.value && paketUntuk(props.member, sesi.value))

watch([slot, idSesi], () => (error.value = ''))

async function buka(jenis: 'gym' | 'kelas') {
  error.value = ''
  if (jenis === 'gym') {
    dialogGym.value = true
    await muatSlot()
  } else {
    idSesi.value = null
    dialogKelas.value = true
    sesiMinggu.value = await jadwalHarian.list().catch(() => [])
  }
}

const muatUlang = () => {
  emit('ubah')
  return load()
}

async function bookGym() {
  const slotDipilih = slot.value
  if (!slotDipilih) {
    error.value = 'Pilih slot.'
    return
  }
  const ok = await act(
    'gym',
    async () =>
      (
        await booking.bookGym({
          tanggal: tgl.value,
          slot_waktu: slotDipilih,
          id_member: props.member.id_member,
        })
      ).message,
    'Gagal booking gym.',
  )
  if (!ok) return
  dialogGym.value = false
  await muatUlang()
}

async function bookKelas() {
  const id = idSesi.value
  if (!id) {
    error.value = 'Pilih kelas.'
    return
  }
  const ok = await act(
    'kelas',
    async () => (await booking.bookKelas(id, props.member.id_member)).message,
    'Gagal booking kelas.',
  )
  if (!ok) return
  dialogKelas.value = false
  await muatUlang()
}

/** FR-ATT-01 without leaving the member's page */
async function hadir(id: number) {
  const ok = await act(
    `hadir-${id}`,
    async () => {
      await presensiGym.mark(id)
      return `${props.member.nama_member} hadir.`
    },
    'Gagal mencatat presensi.',
  )
  if (ok) await load()
}

const dialogBatal = ref(false)
const dibatalkan = ref<Baris | null>(null)
function tanyaBatal(b: Baris) {
  dibatalkan.value = b
  dialogBatal.value = true
}

async function batalkan(b: Baris) {
  const ok = await act(
    'batal',
    async () =>
      (await (b.jenis === 'gym' ? booking.cancelGym(b.id) : booking.cancelKelas(b.id))).message,
    'Gagal membatalkan booking.',
  )
  dialogBatal.value = false
  if (ok) await muatUlang()
}
</script>
