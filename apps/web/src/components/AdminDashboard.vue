<template>
  <DashboardLayout :nav-groups="navGroups" role-label="Admin" />
</template>

<script setup lang="ts">
import DashboardLayout from '@/components/DashboardLayout.vue'

const navGroups = [
  {
    label: 'SDM',
    items: [
      {
        name: 'admin.pegawai',
        label: 'Akun Pegawai',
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
