<template>
  <dl class="saldo">
    <div>
      <dt>Masa aktif</dt>
      <dd :class="{ habis: !aktif }">
        {{ aktif ? `Sampai ${tanggal(member.masa_aktif)}` : 'Tidak aktif' }}
      </dd>
    </div>
    <div>
      <dt>Deposit reguler</dt>
      <dd>{{ rupiah(member.sisa_deposit_reguler) }}</dd>
    </div>
    <div>
      <dt>Paket kelas</dt>
      <dd v-if="!member.paket?.length">Tidak ada</dd>
      <dd v-for="p in member.paket" :key="p.id_deposit_paket">
        {{ p.nama_kelas }} · {{ p.jumlah_deposit_paket }} sesi
        <span class="sampai">sampai {{ tanggal(p.berlaku_sampai) }}</span>
      </dd>
    </div>
  </dl>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { hariIni, rupiah, tanggal } from '@/lib/format'
import { aktifPada } from '@/lib/membership'
import type { MemberDetail } from '@/composables/useMemberTerpilih'

// What the kasir checks before a sale: is the member active, what is left
const props = defineProps<{ member: MemberDetail }>()
const aktif = computed(() => aktifPada(props.member, hariIni()))
</script>

<style scoped>
.saldo {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 16px 24px;
  margin: 0;
  padding: 18px 20px;
  border-radius: 12px;
  background: rgb(var(--v-theme-rail));
}

dt {
  font-size: 0.8125rem;
  color: rgb(var(--v-theme-muted));
}

dd {
  margin: 4px 0 0;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.habis {
  color: rgb(var(--v-theme-error-lighten-1));
}

.sampai {
  display: block;
  font-size: 0.8125rem;
  font-weight: 400;
  color: rgb(var(--v-theme-muted));
}
</style>
