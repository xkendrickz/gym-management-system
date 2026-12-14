<template>
  <div>
    <v-progress-linear v-if="loading" indeterminate color="primary" />
    <template v-else-if="profile">
      <div class="app-card profile-head">
        <div class="avatar">{{ initials }}</div>
        <div>
          <p class="app-card-title">{{ profile.nama_member }}</p>
          <span class="app-chip" :class="profile.status === 1 ? 'success' : 'danger'">
            {{ profile.status === 1 ? 'Aktif' : 'Tidak aktif' }}
          </span>
        </div>
      </div>

      <p class="app-section-title">Keanggotaan</p>
      <div class="app-card">
        <InfoRow
          label="Aktif sampai"
          :value="profile.masa_aktif ? tanggal(profile.masa_aktif) : 'Belum aktif'"
        />
        <InfoRow label="Deposit reguler" :value="rupiah(profile.sisa_deposit_reguler)" />
      </div>

      <p class="app-section-title">Deposit paket kelas</p>
      <p v-if="profile.paket.length === 0" class="app-empty">Tidak ada paket aktif.</p>
      <div v-for="p in profile.paket" :key="p.id_deposit_paket" class="app-card">
        <div class="app-card-row">
          <div>
            <p class="app-card-title">{{ p.nama_kelas }}</p>
            <p class="app-card-meta">Berlaku sampai {{ tanggal(p.berlaku_sampai) }}</p>
          </div>
          <span class="app-chip">{{ p.jumlah_deposit_paket }} sesi</span>
        </div>
      </div>

      <p class="app-section-title">Data diri</p>
      <div class="app-card">
        <InfoRow label="Email" :value="profile.email ?? '—'" />
        <InfoRow label="Telepon" :value="profile.telepon ?? '—'" />
        <InfoRow label="Alamat" :value="profile.alamat ?? '—'" />
        <InfoRow label="Tanggal lahir" :value="tanggal(profile.tanggal_lahir)" />
      </div>
      <p class="app-card-meta">Untuk mengubah data diri atau menambah deposit, hubungi kasir.</p>
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import api from '@/lib/axios'
import { useResource } from '@/composables/useApp'
import { rupiah, tanggal } from '@/lib/format'
import InfoRow from '@/components/InfoRow.vue'
import type { Envelope, ProfileMember } from '@/api/types'

// FR-MEM-05: the member's own profile, deposits and packages
const { data: profile, loading } = useResource<ProfileMember | null>(
  async () => (await api.get<Envelope<ProfileMember>>('/me/member')).data.data,
  null,
)
const initials = computed(() =>
  (profile.value?.nama_member ?? '?')
    .split(' ')
    .map((n) => n[0])
    .join('')
    .slice(0, 2)
    .toUpperCase(),
)
</script>

<style scoped>
.profile-head {
  display: flex;
  align-items: center;
  gap: 14px;
}

.avatar {
  width: 52px;
  height: 52px;
  border-radius: 50%;
  background: linear-gradient(
    135deg,
    rgb(var(--v-theme-primary)),
    rgb(var(--v-theme-primary-darken-1))
  );
  display: grid;
  place-items: center;
  font-weight: 800;
  font-size: 1.1rem;
  color: white;
}
</style>
