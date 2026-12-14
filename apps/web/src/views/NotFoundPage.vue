<template>
  <main class="not-found">
    <BrandMark :size="40" />
    <p class="code cond num">404</p>
    <h1 class="page-title">Halaman tidak ditemukan</h1>
    <p class="page-subtitle mb-6">Alamatnya mungkin salah ketik atau halamannya sudah dipindah.</p>
    <v-btn class="save-btn" :to="{ name: 'login' }">Kembali ke halaman masuk</v-btn>
  </main>
</template>

<script setup lang="ts">
import BrandMark from '@/components/BrandMark.vue'
</script>

<style scoped>
.not-found {
  min-height: 100vh;
  min-height: 100dvh;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
  padding: 24px;
  background: rgb(var(--v-theme-background));
  color: rgb(var(--v-theme-on-surface));
}

.code {
  font-size: 7rem;
  font-weight: 800;
  line-height: 1;
  margin: 16px 0 8px;
  color: rgb(var(--v-theme-primary));
}
</style>
