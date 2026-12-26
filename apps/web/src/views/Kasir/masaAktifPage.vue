<template>
  <div class="page-header">
    <h1 class="page-title">Masa aktif &amp; paket</h1>
    <p class="page-subtitle">
      Membership dan paket kelas yang berakhir dalam {{ days }} hari atau baru saja berakhir, untuk
      ditawarkan perpanjangan. Member yang masa aktifnya habis dinonaktifkan otomatis setiap malam
      pukul 00:05 WIB.
    </p>
  </div>

  <div class="d-flex gap-3 mb-6">
    <v-btn
      :loading="running"
      rounded="lg"
      class="reset-btn-danger"
      prepend-icon="mdi-account-off"
      @click="expireNow"
    >
      Nonaktifkan member yang sudah habis
    </v-btn>
  </div>

  <div class="grid-2">
    <v-card class="table-card">
      <v-card-text class="pa-6">
        <h2 class="section-label">Membership</h2>
        <div v-if="loading" class="d-flex justify-center pa-4">
          <v-progress-circular indeterminate color="primary" size="24" />
        </div>
        <div v-else class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>Member</th>
                <th>Telepon</th>
                <th>Masa aktif</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="member.length === 0">
                <td colspan="3" class="empty-row">Tidak ada data.</td>
              </tr>
              <tr v-for="item in member" :key="item.id_member">
                <td>
                  <router-link
                    :to="{ name: 'kasir.member.detail', params: { id: item.id_member } }"
                    class="name-link"
                  >
                    {{ item.member_id }} / {{ item.nama_member }}
                  </router-link>
                </td>
                <td>{{ item.telepon }}</td>
                <td>
                  <span :class="item.sudah_berakhir ? 'expired-badge' : 'soon-badge'">
                    {{ tanggal(item.masa_aktif) }} ·
                    {{ item.sudah_berakhir ? 'Berakhir' : 'Segera berakhir' }}
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </v-card-text>
    </v-card>

    <v-card class="table-card">
      <v-card-text class="pa-6">
        <h2 class="section-label">Paket kelas</h2>
        <div v-if="loading" class="d-flex justify-center pa-4">
          <v-progress-circular indeterminate color="primary" size="24" />
        </div>
        <div v-else class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>Member</th>
                <th>Kelas</th>
                <th>Sisa sesi</th>
                <th>Berlaku sampai</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="paket.length === 0">
                <td colspan="4" class="empty-row">Tidak ada data.</td>
              </tr>
              <tr v-for="item in paket" :key="item.id_deposit_paket">
                <td>
                  <router-link
                    :to="{ name: 'kasir.member.detail', params: { id: item.id_member } }"
                    class="name-link"
                  >
                    {{ item.member_id }} / {{ item.nama_member }}
                  </router-link>
                </td>
                <td>{{ item.nama_kelas }}</td>
                <td>{{ item.jumlah_deposit_paket }}</td>
                <td>
                  <span :class="item.sudah_berakhir ? 'expired-badge' : 'soon-badge'">
                    {{ tanggal(item.berlaku_sampai) }} ·
                    {{ item.sudah_berakhir ? 'Hangus' : 'Segera berakhir' }}
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </v-card-text>
    </v-card>
  </div>
</template>

<script setup lang="ts">
import type { Expiring } from '@/api/types'
import { ref, onMounted } from 'vue'
import { useToast } from 'vue-toastification'
import { member as memberApi } from '@/api'
import { apiError } from '@/lib/apiError'
import { tanggal } from '@/lib/format'

// FR-EXP-02
const toast = useToast()
const days = 7
const member = ref<Expiring['member']>([])
const paket = ref<Expiring['paket']>([])
const loading = ref(true)
const running = ref(false)

async function load() {
  loading.value = true
  try {
    const data = await memberApi.expiring(days)
    member.value = data.member
    paket.value = data.paket
  } catch {
    toast.error('Gagal memuat data.', { timeout: 2000 })
  } finally {
    loading.value = false
  }
}

onMounted(load)

// FR-EXP-01: the nightly job, run now
async function expireNow() {
  running.value = true
  try {
    const res = await memberApi.expireNow()
    toast.success(res.message, { timeout: 2000 })
    await load()
  } catch (e) {
    toast.error(apiError(e)?.message ?? 'Gagal menonaktifkan member.', { timeout: 3000 })
  } finally {
    running.value = false
  }
}
</script>

<style scoped>
.soon-badge {
  background: rgba(var(--v-theme-warning), 0.15);
  color: rgb(var(--v-theme-warning));
  padding: 2px 10px;
  border-radius: 99px;
  font-size: 0.8rem;
}
</style>
