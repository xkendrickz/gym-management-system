<template>
  <div class="page-header">
    <h2 class="page-title">Aktivasi Member</h2>
    <p class="page-subtitle">Proses aktivasi tahunan member</p>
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
            Proses Aktivasi
          </v-btn>
        </div>
      </form>
    </v-card-text>
  </v-card>
</template>

<script setup lang="ts">
import { ref, reactive } from 'vue'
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
const form = reactive({ id_member: '' })
const errors = ref<Record<string, string[]>>({})

async function store() {
  loading.value = true
  errors.value = {}
  try {
    const res = await api.post('/aktivasi', form)
    const detail = await api.get(`/aktivasi/${res.data.data.id_aktivasi}`)
    printStruk('aktivasi', detail.data.data)
    toast.success('Berhasil Aktivasi Member!', { timeout: 2000 })
    form.id_member = ''
  } catch (e) {
    const body = apiError(e)
    if (body?.errors) errors.value = body.errors
    else toast.error(body?.message ?? 'Gagal memproses aktivasi.', { timeout: 2000 })
  } finally {
    loading.value = false
  }
}
</script>
