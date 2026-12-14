<template>
  <div class="page-header">
    <h2 class="page-title">Edit Instruktur</h2>
    <p class="page-subtitle">Update data instruktur</p>
  </div>

  <v-card class="form-card" rounded="xl">
    <v-card-text class="pa-6">
      <div v-if="fetchLoading" class="d-flex justify-center pa-8">
        <v-progress-circular indeterminate color="primary" />
      </div>
      <form v-else @submit.prevent="update">
        <div class="form-grid">
          <div>
            <p class="field-label">Nama Instruktur</p>
            <v-text-field
              v-model="form.nama_instruktur"
              placeholder="Masukkan nama instruktur"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.nama_instruktur"
            />
          </div>
          <div>
            <p class="field-label">Tanggal Lahir</p>
            <v-text-field
              v-model="form.tanggal_lahir"
              type="date"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.tanggal_lahir"
            />
          </div>
          <div>
            <p class="field-label">Username</p>
            <v-text-field
              v-model="form.username"
              placeholder="Masukkan username"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.username"
            />
          </div>
          <div>
            <p class="field-label">Password Baru</p>
            <v-text-field
              v-model="form.password"
              :type="showPassword ? 'text' : 'password'"
              placeholder="Kosongkan jika tidak diubah"
              variant="outlined"
              density="comfortable"
              :append-inner-icon="showPassword ? 'mdi-eye-off' : 'mdi-eye'"
              @click:append-inner="showPassword = !showPassword"
              :error-messages="errors.password"
            />
          </div>
        </div>
        <v-divider class="my-6" />
        <div class="form-actions">
          <v-btn
            variant="outlined"
            color="grey"
            rounded="lg"
            @click="router.push({ name: 'admin.instruktur.index' })"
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
import { instruktur } from '@/api'
import { ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useForm } from '@/composables/useForm'

const router = useRouter()
const route = useRoute()
const id = route.params.id
const showPassword = ref(false)

const { form, errors, loading, fetchLoading, fetchData, submit } = useForm({
  nama_instruktur: '',
  tanggal_lahir: '',
  username: '',
  password: '',
})

fetchData(
  () => instruktur.get(String(id)),
  (data) => ({
    nama_instruktur: data.nama_instruktur,
    tanggal_lahir: data.tanggal_lahir ?? '',
    username: data.username,
  }),
)

const update = () =>
  submit(
    () => instruktur.update(String(id), form),
    'Berhasil Edit Instruktur!',
    'admin.instruktur.index',
  )
</script>
