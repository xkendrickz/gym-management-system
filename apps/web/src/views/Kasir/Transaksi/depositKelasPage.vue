<template>
  <div class="page-header">
    <h1 class="page-title">Deposit kelas</h1>
    <p class="page-subtitle">
      Jual paket sesi satu kelas: bayar 5 dapat 6 sesi, bayar 10 dapat 13 sesi.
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
            <label class="field-label" for="f-kelas">Kelas</label>
            <v-select
              id="f-kelas"
              v-model="form.id_kelas"
              :items="kelass"
              :item-title="(k: Kelas) => `${k.nama_kelas} · ${rupiah(k.tarif)}/sesi`"
              item-value="id_kelas"
              placeholder="Pilih kelas"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.id_kelas"
            />
          </div>
          <div>
            <label class="field-label" for="f-paket">Paket</label>
            <v-select
              id="f-paket"
              v-model="form.deposit"
              :items="PAKET"
              placeholder="Pilih paket"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.deposit"
            />
          </div>
        </div>
        <p v-if="total !== null" class="total">
          Total bayar <strong class="num">{{ rupiah(total) }}</strong>
        </p>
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
import type { Kelas } from '@/api/types'
import { computed, ref, reactive, onMounted } from 'vue'
import { useToast } from 'vue-toastification'
import { usePrint } from '@/composables/usePrint'
import { useAuthStore } from '@/stores/auth'
import { kelas, transaksi } from '@/api'
import { apiError } from '@/lib/apiError'
import { rupiah } from '@/lib/format'
import MemberPicker from '@/components/MemberPicker.vue'

// FR-DEP-02, BR-08: sessions paid, as in config/gym.php of the API
const PAKET = [
  { value: 5, title: 'Bayar 5, dapat 6 sesi' },
  { value: 10, title: 'Bayar 10, dapat 13 sesi' },
]

const toast = useToast()
const auth = useAuthStore()
const { printStruk } = usePrint()
const loading = ref(false)
const kelass = ref<Kelas[]>([])
const form = reactive<{
  id_member: number | ''
  id_kelas: number | null
  deposit: number | null
}>({ id_member: '', id_kelas: null, deposit: null })
const errors = ref<Record<string, string[]>>({})

const total = computed(() => {
  const k = kelass.value.find((row) => row.id_kelas === form.id_kelas)
  return k && form.deposit ? k.tarif * form.deposit : null
})

onMounted(async () => {
  try {
    kelass.value = await kelas.all()
  } catch {
    toast.error('Gagal memuat data.', { timeout: 2000 })
  }
})

async function store() {
  loading.value = true
  errors.value = {}
  try {
    const res = await transaksi.depositKelas(form)
    toast.success('Deposit kelas tercatat.', { timeout: 2000 })
    form.id_member = ''
    form.id_kelas = null
    form.deposit = null
    printStruk('depositKelas', res.data.id_deposit_paket)
  } catch (e) {
    const body = apiError(e)
    if (body?.errors) errors.value = body.errors
    else toast.error(body?.message ?? 'Gagal memproses deposit.', { timeout: 2000 })
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
.total {
  margin: 8px 0 0;
  text-align: right;
}
</style>
