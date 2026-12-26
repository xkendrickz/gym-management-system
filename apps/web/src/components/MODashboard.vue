<template>
  <DashboardLayout :nav-groups="navGroups" role-label="Manajer operasional" />
</template>

<script setup lang="ts">
import DashboardLayout from '@/components/DashboardLayout.vue'

const navGroups = [
  {
    label: 'Jadwal',
    items: [
      {
        name: 'mo.jadwalUmum',
        label: 'Jadwal umum',
        icon: 'mdi-calendar-clock',
        route: 'mo.jadwalUmum.index',
      },
      {
        name: 'mo.jadwalHarian',
        label: 'Jadwal harian',
        icon: 'mdi-calendar-today',
        route: 'mo.jadwalHarian.index',
      },
      { name: 'mo.izin', label: 'Izin', icon: 'mdi-account-clock', route: 'mo.izin.index' },
      {
        name: 'mo.presensiInstruktur',
        label: 'Presensi instruktur',
        icon: 'mdi-clock-check',
        route: 'mo.presensiInstruktur',
      },
    ],
  },
  {
    label: 'Transaksi',
    items: [
      {
        name: 'mo.pembatalan',
        label: 'Pembatalan',
        icon: 'mdi-receipt-text-remove-outline',
        route: 'mo.pembatalan',
      },
    ],
  },
  {
    label: 'Laporan',
    items: [
      {
        name: 'mo.laporan.pendapatan',
        label: 'Pendapatan',
        icon: 'mdi-chart-line',
        route: 'mo.laporan.pendapatan',
      },
      {
        name: 'mo.laporan.aktivitasKelas',
        label: 'Aktivitas kelas',
        icon: 'mdi-human-handsup',
        route: 'mo.laporan.aktivitasKelas',
      },
      {
        name: 'mo.laporan.aktivitasGym',
        label: 'Aktivitas gym',
        icon: 'mdi-dumbbell',
        route: 'mo.laporan.aktivitasGym',
      },
      {
        name: 'mo.laporan.kinerja',
        label: 'Kinerja instruktur',
        icon: 'mdi-account-star',
        route: 'mo.laporan.kinerja',
      },
    ],
  },
]
</script>
