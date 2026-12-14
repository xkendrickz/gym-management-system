<template>
  <div>
    <v-progress-linear v-if="loading" indeterminate color="primary" />
    <template v-else-if="profile">
      <ProfileHead :name="profile.nama_instruktur" role="Instruktur" />

      <div class="stat mt-4">
        <span class="stat-value cond">{{ profile.waktu_terlambat }}</span>
        <span class="stat-label">Menit terlambat bulan ini</span>
      </div>

      <h2 class="app-section-title">Data diri</h2>
      <div class="app-card">
        <InfoRow label="Tanggal lahir" :value="tanggal(profile.tanggal_lahir)" />
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { me } from '@/api'
import { useResource } from '@/composables/useResource'
import { tanggal } from '@/lib/format'
import InfoRow from '@/components/InfoRow.vue'
import ProfileHead from '@/components/ProfileHead.vue'
import type { ProfileInstruktur } from '@/api/types'

const { data: profile, loading } = useResource<ProfileInstruktur | null>(me.instruktur, null)
</script>
