<template>
  <div class="page-header">
    <h2 class="page-title">Deposit Reguler</h2>
    <p class="page-subtitle">Proses deposit reguler member</p>
  </div>

  <v-card class="form-card" rounded="xl">
    <v-card-text class="pa-6">
      <form @submit.prevent="store">
        <div class="form-grid">
          <div>
            <p class="field-label">Member</p>
            <MemberPicker v-model="form.id_member" :error-messages="errors.id_member" />
          </div>
          <div>
            <p class="field-label">Kasir</p>
            <v-text-field
              :model-value="auth.user?.name"
              readonly
              variant="outlined"
              density="comfortable"
              hint="Transaksi dicatat atas nama akun yang login"
              persistent-hint
            />
          </div>
          <div>
            <p class="field-label">Jumlah Deposit (Rp)</p>
            <v-text-field
              v-model="form.deposit"
              type="number"
              placeholder="Masukkan jumlah deposit"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.deposit"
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
            prepend-icon="mdi-cash-plus"
          >
            Proses Deposit
          </v-btn>
        </div>
      </form>
    </v-card-text>
  </v-card>
</template>

<script setup lang="ts">
import type { Kelas } from '@/api/types'
import { ref, reactive, onMounted } from 'vue'
import { useToast } from 'vue-toastification'
import { useStruk } from '@/composables/useStruk'
import { useAuthStore } from '@/stores/auth'
import api from '@/lib/axios'
import { apiError } from '@/lib/apiError'
import MemberPicker from '@/components/MemberPicker.vue'

const toast = useToast()
const auth = useAuthStore()
const { printStruk } = useStruk()
const loading = ref(false)
const kelass = ref<Kelas[]>([])
const form = reactive({ id_member: '', id_kelas: '', deposit: '' })
const errors = ref<Record<string, string[]>>({})

onMounted(async () => {
  try {
    const res = await api.get('/kelas', { params: { per_page: 100 } })
    kelass.value = res.data.data
  } catch {
    toast.error('Gagal memuat data.', { timeout: 2000 })
  }
})

async function store() {
  loading.value = true
  errors.value = {}
  try {
    const res = await api.post('/depositKelas', form)
    const detail = await api.get(`/depositKelas/${res.data.data.id_deposit_paket}`)
    printStruk('depositKelas', detail.data.data)
    toast.success('Berhasil Deposit Kelas!', { timeout: 2000 })
    form.id_member = ''
    form.id_kelas = ''
    form.deposit = ''
  } catch (e) {
    const body = apiError(e)
    if (body?.errors) errors.value = body.errors
    else toast.error(body?.message ?? 'Gagal memproses deposit.', { timeout: 2000 })
  } finally {
    loading.value = false
  }
}
</script>
