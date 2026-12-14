<template>
  <div class="page-header">
    <h2 class="page-title">Edit Akun</h2>
    <p class="page-subtitle">Update data akun pegawai</p>
  </div>

  <v-card class="form-card" rounded="xl">
    <v-card-text class="pa-6">
      <div v-if="fetchLoading" class="d-flex justify-center pa-8">
        <v-progress-circular indeterminate color="primary" />
      </div>
      <form v-else @submit.prevent="update">
        <div class="form-grid">
          <div>
            <p class="field-label">Nama Pegawai</p>
            <v-text-field
              v-model="form.nama_pegawai"
              placeholder="Masukkan nama pegawai"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.nama_pegawai"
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
            <p class="field-label">Role</p>
            <v-select
              v-model="form.id_role"
              :items="roleOptions"
              item-title="label"
              item-value="value"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.id_role"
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
            @click="router.push({ name: 'admin.pegawai.index' })"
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
import { pegawai } from '@/api'
import { ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useForm } from '@/composables/useForm'

const router = useRouter()
const route = useRoute()
const id = route.params.id
const showPassword = ref(false)
const roleOptions = [
  { label: 'Admin', value: 1 },
  { label: 'Manajer Operasional', value: 2 },
  { label: 'Kasir', value: 3 },
]

const { form, errors, loading, fetchLoading, fetchData, submit } = useForm({
  nama_pegawai: '',
  tanggal_lahir: '',
  id_role: 3,
  username: '',
  password: '',
})

fetchData(
  () => pegawai.get(String(id)),
  (data) => ({
    nama_pegawai: data.nama_pegawai,
    tanggal_lahir: data.tanggal_lahir ?? '',
    id_role: data.id_role,
    username: data.username,
  }),
)

const update = () =>
  submit(() => pegawai.update(String(id), form), 'Berhasil Edit Akun!', 'admin.pegawai.index')
</script>
