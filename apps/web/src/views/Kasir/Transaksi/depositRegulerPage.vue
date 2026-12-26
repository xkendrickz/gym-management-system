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
            <label class="field-label" for="f-jumlah-deposit-rp">Jumlah deposit (Rp)</label>
            <v-text-field
              id="f-jumlah-deposit-rp"
              v-model.number="form.deposit"
              type="number"
              min="1"
              placeholder="Contoh: 3000000"
              variant="outlined"
              density="comfortable"
              :hint="Number(form.deposit) > 0 ? rupiah(form.deposit) : ''"
              persistent-hint
              :error-messages="errors.deposit"
            />
          </div>
        </div>
        <MemberSaldo v-if="terpilih" :member="terpilih" class="mt-4" />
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

  <!-- A top-up can't be undone, so confirm it first -->
  <ConfirmDialog
    v-if="target"
    v-model="dialog"
    :title="`Top up ${rupiah(jumlah)}?`"
    confirm-label="Ya, proses"
    :loading="loading"
    @confirm="store"
  >
    <InfoRow label="Member" :value="`${target.member_id} · ${target.nama_member}`" />
    <InfoRow label="Jumlah deposit" :value="rupiah(jumlah)" />
    <InfoRow label="Bonus" :value="rupiah(bonus)" />
    <InfoRow label="Sisa deposit sekarang" :value="rupiah(target.sisa_deposit_reguler)" />
    <InfoRow
      label="Sisa deposit sesudahnya"
      :value="rupiah(target.sisa_deposit_reguler + jumlah + bonus)"
    />
    <p class="dialog-subtitle pt-4">Transaksi yang sudah diproses tidak bisa dibatalkan.</p>
  </ConfirmDialog>
</template>

<script setup lang="ts">
import { computed, ref, reactive } from 'vue'
import { useToast } from 'vue-toastification'
import { usePrint } from '@/composables/usePrint'
import { useAuthStore } from '@/stores/auth'
import { member, transaksi } from '@/api'
import type { Member } from '@/api/types'
import { apiError } from '@/lib/apiError'
import { rupiah } from '@/lib/format'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import InfoRow from '@/components/InfoRow.vue'
import MemberPicker from '@/components/MemberPicker.vue'
import MemberSaldo from '@/components/MemberSaldo.vue'
import { useMemberTerpilih } from '@/composables/useMemberTerpilih'

const toast = useToast()
const auth = useAuthStore()
const { printStruk } = usePrint()
const loading = ref(false)

const form = reactive<{ id_member: number | null; deposit: number | '' }>({
  id_member: null,
  deposit: '',
})
const { terpilih, dariUrl } = useMemberTerpilih(form)
const errors = ref<Record<string, string[]>>({})

const dialog = ref(false)
const target = ref<Member | null>(null)
const jumlah = computed(() => Number(form.deposit) || 0)

// BR-06, as in config/gym.php of the API, which works out the real bonus
const bonus = computed(() =>
  (target.value?.sisa_deposit_reguler ?? 0) >= 500_000
    ? Math.floor(jumlah.value / 3_000_000) * 300_000
    : 0,
)

/** Show who gets the money and the balance it leads to */
async function ask() {
  errors.value = {}
  if (!form.id_member) errors.value.id_member = ['Pilih member terlebih dahulu.']
  if (jumlah.value <= 0) errors.value.deposit = ['Isi jumlah deposit.']
  if (!form.id_member || jumlah.value <= 0) return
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
    const res = await transaksi.depositReguler(form)
    toast.success('Deposit reguler tercatat.', { timeout: 2000 })
    // Opened for one member: Kembali then returns to their page
    printStruk('depositReguler', res.data.id_deposit_reguler, dariUrl())
    dialog.value = false
    form.id_member = null
    form.deposit = ''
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
