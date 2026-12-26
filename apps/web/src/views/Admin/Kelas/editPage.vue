<template>
  <div class="page-header">
    <h1 class="page-title">Ubah kelas</h1>
    <p class="page-subtitle">Perbarui nama atau tarif kelas.</p>
  </div>

  <v-card class="form-card">
    <v-card-text class="pa-6">
      <div v-if="fetchLoading" class="d-flex justify-center pa-8">
        <v-progress-circular indeterminate color="primary" />
      </div>
      <form v-else @submit.prevent="update">
        <div class="form-grid">
          <div>
            <label class="field-label" for="f-nama-kelas">Nama kelas</label>
            <v-text-field
              id="f-nama-kelas"
              v-model="form.nama_kelas"
              placeholder="Contoh: Yoga, Zumba, Body Combat"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.nama_kelas"
            />
          </div>
          <div>
            <label class="field-label" for="f-tarif-rp">Tarif (Rp)</label>
            <v-text-field
              id="f-tarif-rp"
              v-model="form.tarif"
              type="number"
              placeholder="Contoh: 50000"
              variant="outlined"
              density="comfortable"
              prefix="Rp"
              :error-messages="errors.tarif"
            />
          </div>
        </div>
        <v-divider class="my-6" />
        <div class="form-actions">
          <v-btn
            variant="outlined"
            color="muted"
            rounded="lg"
            @click="kembaliKe(router, 'admin.kelas.index')"
            >Batal</v-btn
          >
          <v-btn type="submit" :loading="loading" rounded="lg" class="save-btn">
            <v-icon start>mdi-content-save</v-icon>Simpan
          </v-btn>
        </div>
      </form>
    </v-card-text>
  </v-card>
</template>

<script setup lang="ts">
import { kelas } from '@/api'
import { useRouter, useRoute } from 'vue-router'
import { useForm } from '@/composables/useForm'
import { kembaliKe } from '@/lib/kembali'

const router = useRouter()
const route = useRoute()
const id = route.params.id

const { form, errors, loading, fetchLoading, fetchData, submit } = useForm({
  nama_kelas: '',
  tarif: '',
})

fetchData(
  () => kelas.get(String(id)),
  (data) => ({
    nama_kelas: data.nama_kelas,
    tarif: String(data.tarif),
  }),
)

const update = () =>
  submit(() => kelas.update(String(id), form), 'Kelas diperbarui.', 'admin.kelas.index')
</script>
