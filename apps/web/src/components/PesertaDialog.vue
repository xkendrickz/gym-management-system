<template>
  <ConfirmDialog v-if="sesi" v-model="terbuka" :title="`Peserta ${sesi.nama_kelas ?? 'kelas'}`">
    <p class="row-meta mb-4">
      {{ hariTanggal(sesi.hari) }} {{ jam(sesi.jam) }}
      <template v-if="libur"> · Kelas diliburkan, booking di bawah ini sudah dibatalkan.</template>
    </p>
    <v-progress-linear v-if="loading" indeterminate />
    <p v-else-if="gagal" class="home-empty">Daftar peserta gagal dimuat.</p>
    <p v-else-if="!peserta.length" class="home-empty">Belum ada member yang booking.</p>
    <ul v-else class="row-list peserta">
      <li v-for="p in peserta" :key="p.id_booking_kelas">
        <span class="row-main">
          <span class="row-title">{{ p.nama_member }}</span>
          <span class="row-meta">{{ p.member_id }}</span>
        </span>
        <span v-if="p.status === CLASS_BOOKING.Attended" class="text-right">
          <span class="app-chip success">Hadir</span>
          <span v-if="p.dicatat_oleh" class="row-meta d-block">oleh {{ p.dicatat_oleh }}</span>
        </span>
        <v-btn
          v-else-if="catat && p.status === CLASS_BOOKING.Booked"
          size="small"
          class="presensi-btn"
          :loading="busy === p.id_booking_kelas"
          :aria-label="`Catat ${p.nama_member} hadir`"
          @click="hadir(p)"
        >
          Catat hadir
        </v-btn>
        <a v-else-if="p.telepon" :href="`tel:${p.telepon}`" class="home-link">{{ p.telepon }}</a>
        <span v-else class="row-meta">Tanpa telepon</span>
      </li>
    </ul>
  </ConfirmDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { jadwalHarian, presensiKelas } from '@/api'
import type { Row } from '@/api/types'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import { useAction } from '@/composables/useResource'
import { hariTanggal, jam } from '@/lib/format'
import { CLASS_BOOKING } from '@/lib/status'

export interface Sesi {
  id_jadwal_harian: number
  nama_kelas?: string
  hari: string
  jam?: string | null
}

// Who booked a class and how to reach them, for when it changes. With
// `catat` the MO marks those present that the instructor missed (FR-ATT-07).
// Opens when `sesi` is set.
defineProps<{ catat?: boolean }>()
const emit = defineEmits<{ tercatat: [] }>()
const sesi = defineModel<Sesi | null>('sesi', { required: true })
const terbuka = computed({
  get: () => sesi.value !== null,
  set: (v) => {
    if (!v) sesi.value = null
  },
})

const peserta = ref<Row<'jadwalHarian.peserta'>[]>([])
const loading = ref(false)
const gagal = ref(false)
const libur = computed(() => peserta.value.some((p) => p.status === CLASS_BOOKING.Libur))

watch(
  sesi,
  async (s) => {
    peserta.value = []
    gagal.value = false
    if (!s) return
    loading.value = true
    try {
      const hasil = await jadwalHarian.peserta(s.id_jadwal_harian)
      if (sesi.value === s) peserta.value = hasil
    } catch {
      if (sesi.value === s) gagal.value = true
    } finally {
      if (sesi.value === s) loading.value = false
    }
  },
  { immediate: true },
)

const { busy, act } = useAction()
async function hadir(p: Row<'jadwalHarian.peserta'>) {
  const ok = await act(
    p.id_booking_kelas,
    async () => (await presensiKelas.mark(p.id_booking_kelas)).message,
    'Gagal mencatat presensi.',
  )
  if (!ok) return
  p.status = CLASS_BOOKING.Attended
  emit('tercatat')
}
</script>

<style scoped>
.peserta {
  max-height: 50vh;
  overflow-y: auto;
}

.peserta li {
  padding-inline: 0;
}
</style>
