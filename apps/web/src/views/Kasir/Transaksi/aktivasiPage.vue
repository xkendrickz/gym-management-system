<template>
  <div class="page-header">
    <h1 class="page-title">Aktivasi member</h1>
    <p class="page-subtitle">Aktifkan member untuk satu tahun.</p>
  </div>

  <v-card class="form-card">
    <v-card-text class="pa-6">
      <form @submit.prevent="ask">
        <div class="form-grid">
          <div>
            <label class="field-label" for="f-member">Member</label>
            <MemberPicker
              id="f-member"
              v-model="form.id_member"
              :error-messages="errors.id_member"
            />
          </div>
          <div>
            <label class="field-label" for="f-kasir">Kasir</label>
            <v-text-field
              id="f-kasir"
              :model-value="auth.user?.name"
              readonly
              variant="outlined"
              density="comfortable"
              hint="Transaksi dicatat atas nama akun yang sedang masuk."
              persistent-hint
            />
          </div>
        </div>
        <v-divider class="my-6" />
        <div class="form-actions">
          <v-btn
            type="submit"
            :loading="loading"
            rounded="lg"
            class="save-btn"
            prepend-icon="mdi-check"
          >
            Proses aktivasi
          </v-btn>
        </div>
      </form>
    </v-card-text>
  </v-card>

  <!-- An activation can't be undone, so confirm it first -->
  <v-dialog v-model="dialog" max-width="440">
    <v-card v-if="target" class="dialog-card">
      <v-card-text class="pa-6">
        <h2 class="dialog-title mb-4">Aktivasi {{ target.nama_member }}?</h2>
        <InfoRow label="Nomor member" :value="target.member_id ?? '—'" />
        <InfoRow label="Biaya" value="Rp 3.000.000" />
        <InfoRow
          label="Masa aktif sekarang"
          :value="masihAktif ? `sampai ${tanggal(target.masa_aktif)}` : 'Tidak aktif'"
        />
        <v-alert v-if="masihAktif" type="warning" variant="tonal" density="compact" class="mt-4">
          Member ini masih aktif. Masa aktifnya akan ditambah satu tahun lagi.
        </v-alert>
        <p class="dialog-subtitle pt-4">Transaksi yang sudah diproses tidak bisa dibatalkan.</p>
      </v-card-text>
      <v-card-actions class="px-6 pb-6 pt-0">
        <v-spacer />
        <v-btn variant="outlined" color="muted" rounded="lg" @click="dialog = false">Batal</v-btn>
        <v-btn class="save-btn" variant="flat" rounded="lg" :loading="loading" @click="store">
          Ya, aktivasi
        </v-btn>
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>

<script setup lang="ts">
import { computed, ref, reactive } from 'vue'
import { useToast } from 'vue-toastification'
import { usePrint } from '@/composables/usePrint'
import { useAuthStore } from '@/stores/auth'
import { member, transaksi } from '@/api'
import type { Member } from '@/api/types'
import { apiError } from '@/lib/apiError'
import InfoRow from '@/components/InfoRow.vue'
import { hariIni, tanggal } from '@/lib/format'
import MemberPicker from '@/components/MemberPicker.vue'

const toast = useToast()
const auth = useAuthStore()
const { printStruk } = usePrint()
const loading = ref(false)
const form = reactive({ id_member: '' })
const errors = ref<Record<string, string[]>>({})

const dialog = ref(false)
const target = ref<Member | null>(null)
const masihAktif = computed(() => (target.value?.masa_aktif ?? '') >= hariIni())

/** Show who is activated and until when they are active now */
async function ask() {
  errors.value = {}
  if (!form.id_member) {
    errors.value = { id_member: ['Pilih member terlebih dahulu.'] }
    return
  }
  loading.value = true
  try {
    target.value = await member.get(form.id_member)
    dialog.value = true
  } catch (e) {
    toast.error(apiError(e)?.message ?? 'Gagal memuat data member.', { timeout: 3000 })
  } finally {
    loading.value = false
  }
}

async function store() {
  loading.value = true
  errors.value = {}
  try {
    const res = await transaksi.aktivasi(form)
    toast.success('Member diaktivasi.', { timeout: 2000 })
    form.id_member = ''
    printStruk('aktivasi', res.data.id_aktivasi)
  } catch (e) {
    dialog.value = false
    const body = apiError(e)
    if (body?.errors) errors.value = body.errors
    else toast.error(body?.message ?? 'Gagal memproses aktivasi.', { timeout: 2000 })
  } finally {
    loading.value = false
  }
}
</script>
