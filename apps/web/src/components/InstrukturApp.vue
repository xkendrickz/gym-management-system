<template>
  <AppLayout :tabs="tabs" role-label="Instruktur" notifikasi="instruktur.notifikasi" />
</template>

<script setup lang="ts">
import AppLayout, { type AppTab } from '@/components/AppLayout.vue'

const tabs: AppTab[] = [
  { route: 'instruktur.beranda', label: 'Hari ini', icon: 'mdi-account-check' },
  { route: 'instruktur.jadwal', label: 'Jadwal', icon: 'mdi-calendar-clock' },
  { route: 'instruktur.riwayat', label: 'Riwayat', icon: 'mdi-history' },
  { route: 'instruktur.profil', label: 'Profil', icon: 'mdi-account-circle' },
]
</script>
