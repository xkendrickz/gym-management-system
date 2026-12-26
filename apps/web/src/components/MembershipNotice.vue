<template>
  <v-alert v-if="pesan" type="warning" variant="tonal" density="compact" class="my-4">
    {{ pesan }}
    <template #append>
      <v-btn size="small" variant="text" :loading="loading" @click="emit('reload')">Perbarui</v-btn>
    </template>
  </v-alert>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { hariIni, tanggal } from '@/lib/format'
import { aktifPada } from '@/lib/membership'
import type { ProfileMember } from '@/api/types'

// Sends a member whose membership does not cover the days shown to the kasir.
// Perbarui reads the profile again after the kasir activated it.
const props = defineProps<{
  profile: ProfileMember | null
  /** The last day that can be booked on this screen */
  sampai: string
  loading?: boolean
}>()
const emit = defineEmits<{ reload: [] }>()

const pesan = computed(() => {
  const p = props.profile
  if (!p || aktifPada(p, props.sampai)) return ''
  if (aktifPada(p, hariIni()))
    return `Membership Anda aktif sampai ${tanggal(p.masa_aktif)}. Perpanjang di kasir untuk booking sesudah tanggal itu.`
  return p.masa_aktif
    ? 'Membership Anda sudah tidak aktif. Aktivasi lagi di kasir untuk booking.'
    : 'Membership Anda belum aktif. Aktivasi di kasir untuk mulai booking.'
})
</script>
