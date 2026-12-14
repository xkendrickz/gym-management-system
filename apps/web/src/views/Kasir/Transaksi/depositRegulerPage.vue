<template>
  <div class="page-header">
    <h1 class="page-title">Deposit reguler</h1>
    <p class="page-subtitle">
      Top up deposit uang member (bonus Rp 300.000 tiap Rp 3.000.000 bila sisa deposit minimal Rp
      500.000)
    </p>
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
          <div>
            <label class="field-label" for="f-jumlah-deposit-rp">Jumlah deposit (Rp)</label>
            <v-text-field
              id="f-jumlah-deposit-rp"
              v-model.number="form.deposit"
              type="number"
              min="1"
              placeholder="Contoh: 3000000"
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
            Proses deposit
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

const form = reactive<{ id_member: number | ''; deposit: number | '' }>({
  id_member: '',
  deposit: '',
})
const errors = ref<Record<string, string[]>>({})

async function store() {
  loading.value = true
  errors.value = {}
  try {
    const res = await transaksi.depositReguler(form)
    toast.success('Deposit reguler tercatat.', { timeout: 2000 })
    form.id_member = ''
    form.deposit = ''
    printStruk('depositReguler', res.data.id_deposit_reguler)
  } catch (e) {
    const body = apiError(e)
    if (body?.errors) errors.value = body.errors
    else toast.error(body?.message ?? 'Gagal memproses deposit.', { timeout: 2000 })
  } finally {
    loading.value = false
  }
}
</script>
