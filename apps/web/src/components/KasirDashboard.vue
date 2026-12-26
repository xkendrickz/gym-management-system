<template>
  <DashboardLayout :nav-groups="navGroups" role-label="Kasir" />
</template>

<script setup lang="ts">
import DashboardLayout from '@/components/DashboardLayout.vue'

const navGroups = [
  {
    items: [
      {
        name: 'kasir.member',
        label: 'Member',
        icon: 'mdi-account-group',
        route: 'kasir.member.index',
      },
    ],
  },
  {
    label: 'Transaksi',
    items: [
      {
        name: 'kasir.aktivasi',
        label: 'Aktivasi',
        icon: 'mdi-card-account-details',
        route: 'kasir.aktivasi',
      },
      {
        name: 'kasir.depositreguler',
        label: 'Deposit reguler',
        icon: 'mdi-cash-plus',
        route: 'kasir.depositreguler',
      },
      {
        name: 'kasir.depositkelas',
        label: 'Deposit kelas',
        icon: 'mdi-cash-multiple',
        route: 'kasir.depositkelas',
      },
      {
        name: 'kasir.transaksi',
        label: 'Daftar transaksi',
        icon: 'mdi-receipt-text-outline',
        route: 'kasir.transaksi',
      },
    ],
  },
  {
    label: 'Presensi',
    items: [
      {
        name: 'kasir.presensiGym',
        label: 'Presensi gym',
        icon: 'mdi-dumbbell',
        route: 'kasir.presensiGym',
      },
      {
        name: 'kasir.presensiKelas',
        label: 'Presensi kelas',
        icon: 'mdi-human-handsup',
        route: 'kasir.presensiKelas',
      },
    ],
  },
  {
    label: 'Lainnya',
    items: [
      {
        name: 'kasir.masaAktif',
        label: 'Masa aktif & paket',
        icon: 'mdi-calendar-alert',
        route: 'kasir.masaAktif',
      },
    ],
  },
]
</script>
