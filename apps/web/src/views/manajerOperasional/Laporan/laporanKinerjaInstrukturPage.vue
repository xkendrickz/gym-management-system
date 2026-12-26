<template>
  <LaporanLayar
    title="Laporan kinerja instruktur"
    subtitle="Kehadiran dan keterlambatan instruktur per bulan."
    jenis="kinerja"
    periode="dropdownAktivitasKelas"
    bulanan
  />
</template>

<script setup lang="ts">
import LaporanLayar from './LaporanLayar.vue'
</script>
