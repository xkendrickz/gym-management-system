<template>
  <AppLayout :tabs="tabs" role-label="Member" notifikasi="member.notifikasi" />
</template>

<script setup lang="ts">
import AppLayout, { type AppTab } from '@/components/AppLayout.vue'

const tabs: AppTab[] = [
  { route: 'member.beranda', label: 'Kelas', icon: 'mdi-calendar-star' },
  { route: 'member.gym', label: 'Gym', icon: 'mdi-dumbbell' },
  { route: 'member.riwayat', label: 'Riwayat', icon: 'mdi-history' },
  { route: 'member.profil', label: 'Profil', icon: 'mdi-account-circle' },
]
</script>
