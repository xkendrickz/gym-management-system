<template>
  <div class="page-header">
    <h1 class="page-title">Deposit kelas</h1>
    <p class="page-subtitle">
      Jual paket sesi satu kelas: bayar 5 dapat 6 sesi, bayar 10 dapat 13 sesi.
    </p>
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
              :terpilih="terpilih"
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
        <MemberSaldo v-if="terpilih" :member="terpilih" class="mt-4" />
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

  <!-- A sale can't be undone, so confirm it first -->
  <ConfirmDialog
    v-if="target"
    v-model="dialog"
    :title="`Jual paket ${kelasDipilih?.nama_kelas}?`"
    confirm-label="Ya, proses"
    :loading="loading"
    @confirm="store"
  >
    <InfoRow label="Member" :value="`${target.member_id} · ${target.nama_member}`" />
    <InfoRow label="Kelas" :value="kelasDipilih?.nama_kelas ?? '—'" />
    <InfoRow label="Paket" :value="PAKET.find((p) => p.value === form.deposit)?.title ?? '—'" />
    <InfoRow label="Total bayar" :value="rupiah(total)" />
    <p class="dialog-subtitle pt-4">Transaksi yang sudah diproses tidak bisa dibatalkan.</p>
  </ConfirmDialog>
</template>

<script setup lang="ts">
import type { Kelas, Member } from '@/api/types'
import { computed, ref, reactive, onMounted } from 'vue'
import { useToast } from 'vue-toastification'
import { usePrint } from '@/composables/usePrint'
import { useAuthStore } from '@/stores/auth'
import { kelas, member, transaksi } from '@/api'
import { apiError } from '@/lib/apiError'
import { rupiah } from '@/lib/format'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import InfoRow from '@/components/InfoRow.vue'
import MemberPicker from '@/components/MemberPicker.vue'
import MemberSaldo from '@/components/MemberSaldo.vue'
import { useMemberTerpilih } from '@/composables/useMemberTerpilih'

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
  id_member: number | null
  id_kelas: number | null
  deposit: number | null
}>({ id_member: null, id_kelas: null, deposit: null })
const { terpilih, dariUrl } = useMemberTerpilih(form)
const errors = ref<Record<string, string[]>>({})

const dialog = ref(false)
const target = ref<Member | null>(null)
const kelasDipilih = computed(() => kelass.value.find((k) => k.id_kelas === form.id_kelas))
const total = computed(() => {
  const k = kelasDipilih.value
  return k && form.deposit ? k.tarif * form.deposit : null
})

onMounted(async () => {
  try {
    kelass.value = await kelas.all()
  } catch {
    toast.error('Gagal memuat data.', { timeout: 2000 })
  }
})

/** Show who buys what, and what they pay */
async function ask() {
  errors.value = {}
  if (!form.id_member) errors.value.id_member = ['Pilih member terlebih dahulu.']
  if (!form.id_kelas) errors.value.id_kelas = ['Pilih kelas terlebih dahulu.']
  if (!form.deposit) errors.value.deposit = ['Pilih paket terlebih dahulu.']
  if (!form.id_member || !form.id_kelas || !form.deposit) return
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
    const res = await transaksi.depositKelas(form)
    toast.success('Deposit kelas tercatat.', { timeout: 2000 })
    // Opened for one member: Kembali then returns to their page
    printStruk('depositKelas', res.data.id_deposit_paket, dariUrl())
    dialog.value = false
    form.id_member = null
    form.id_kelas = null
    form.deposit = null
  } catch (e) {
    dialog.value = false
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
