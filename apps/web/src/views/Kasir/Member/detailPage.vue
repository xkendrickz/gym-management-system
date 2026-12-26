<template>
  <v-progress-linear v-if="loading && !m" indeterminate color="primary" />
  <p v-else-if="!m" class="home-panel home-empty">Member tidak ditemukan.</p>
  <template v-else>
    <div class="page-header">
      <div>
        <h1 class="page-title">{{ m.nama_member }}</h1>
        <p class="page-subtitle">Nomor member {{ m.member_id }}</p>
      </div>
      <div class="quick-actions">
        <v-btn :to="ke('kasir.aktivasi')" class="new-btn">
          {{ aktif ? 'Perpanjang' : 'Aktivasi' }}
        </v-btn>
        <v-btn :to="ke('kasir.depositreguler')" variant="outlined">Deposit reguler</v-btn>
        <v-btn :to="ke('kasir.depositkelas')" variant="outlined">Deposit kelas</v-btn>
      </div>
    </div>

    <MemberSaldo :member="m" class="saldo-member" />

    <BookingMember :member="m" @ubah="load" />

    <section class="mt-8" aria-labelledby="data-diri">
      <div class="home-head">
        <h2 id="data-diri">Data diri</h2>
        <div class="quick-actions">
          <v-btn
            size="small"
            variant="text"
            prepend-icon="mdi-pencil"
            :to="{ name: 'kasir.member.edit', params: { id: m.id_member } }"
          >
            Ubah
          </v-btn>
          <v-btn
            size="small"
            variant="text"
            prepend-icon="mdi-card-account-details"
            @click="printStruk('kartu', m.id_member)"
          >
            Cetak kartu
          </v-btn>
        </div>
      </div>
      <div class="home-panel data-diri">
        <InfoRow label="Telepon" :value="m.telepon || '—'" />
        <InfoRow label="Email" :value="m.email || '—'" />
        <InfoRow label="Alamat" :value="m.alamat || '—'" />
        <InfoRow label="Tanggal lahir" :value="tanggal(m.tanggal_lahir)" />
        <InfoRow label="Username" :value="m.username || '—'" />
        <InfoRow label="Terdaftar sejak" :value="tanggal(m.tanggal_daftar)" />
      </div>
    </section>
  </template>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { member } from '@/api'
import BookingMember from '@/components/BookingMember.vue'
import InfoRow from '@/components/InfoRow.vue'
import MemberSaldo from '@/components/MemberSaldo.vue'
import type { MemberDetail } from '@/composables/useMemberTerpilih'
import { usePrint } from '@/composables/usePrint'
import { useResource } from '@/composables/useResource'
import { hariIni, tanggal } from '@/lib/format'
import { aktifPada } from '@/lib/membership'

// One member at the desk: what they have left, and every sale one tap away
const id = String(useRoute().params.id)
const { data: m, loading, load } = useResource<MemberDetail | null>(() => member.get(id), null)
const { printStruk } = usePrint()

const aktif = computed(() => !!m.value && aktifPada(m.value, hariIni()))
const ke = (name: string) => ({ name, query: { member: id } })
</script>

<style scoped>
.saldo.saldo-member {
  background: rgb(var(--v-theme-surface));
}

.data-diri {
  padding: 12px 20px;
}
</style>
