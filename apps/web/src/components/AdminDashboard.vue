<template>
  <DashboardLayout :nav-groups="navGroups" role-label="Admin" />
</template>

<script setup lang="ts">
import DashboardLayout from '@/components/DashboardLayout.vue'

const navGroups = [
  {
    label: 'Kelola',
    items: [
      {
        name: 'admin.pegawai',
        label: 'Akun pegawai',
        icon: 'mdi-account-key',
        route: 'admin.pegawai.index',
      },
      {
        name: 'admin.instruktur',
        label: 'Instruktur',
        icon: 'mdi-account-tie',
        route: 'admin.instruktur.index',
      },
      { name: 'admin.kelas', label: 'Kelas', icon: 'mdi-yoga', route: 'admin.kelas.index' },
    ],
  },
]
</script>
