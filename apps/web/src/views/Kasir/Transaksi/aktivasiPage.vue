<template>
  <div class="page-header">
    <h1 class="page-title">Aktivasi member</h1>
    <p class="page-subtitle">Aktifkan member untuk satu tahun.</p>
  </div>

  <v-card class="form-card">
    <v-card-text class="pa-6">
      <form @submit.prevent="store">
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
</template>

<script setup lang="ts">
import { ref, reactive } from 'vue'
import { useToast } from 'vue-toastification'
import { usePrint } from '@/composables/usePrint'
import { useAuthStore } from '@/stores/auth'
import { transaksi } from '@/api'
import { apiError } from '@/lib/apiError'
import MemberPicker from '@/components/MemberPicker.vue'

const toast = useToast()
const auth = useAuthStore()
const { printStruk } = usePrint()
const loading = ref(false)
const form = reactive({ id_member: '' })
const errors = ref<Record<string, string[]>>({})

async function store() {
  loading.value = true
  errors.value = {}
  try {
    const res = await transaksi.aktivasi(form)
    toast.success('Member diaktivasi.', { timeout: 2000 })
    form.id_member = ''
    printStruk('aktivasi', res.data.id_aktivasi)
  } catch (e) {
    const body = apiError(e)
    if (body?.errors) errors.value = body.errors
    else toast.error(body?.message ?? 'Gagal memproses aktivasi.', { timeout: 2000 })
  } finally {
    loading.value = false
  }
}
</script>
