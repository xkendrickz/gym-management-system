<template>
  <div class="page-header">
    <h2 class="page-title">Edit Member</h2>
    <p class="page-subtitle">Update member information</p>
  </div>

  <v-card class="form-card" rounded="xl">
    <v-card-text class="pa-6">
      <div v-if="fetchLoading" class="d-flex justify-center pa-8">
        <v-progress-circular indeterminate color="primary" />
      </div>

      <form v-else @submit.prevent="update">
        <div class="form-grid">
          <div>
            <p class="field-label">Nama Member</p>
            <v-text-field
              v-model="form.nama_member"
              placeholder="Masukkan nama member"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.nama_member"
            />
          </div>

          <div>
            <p class="field-label">Email</p>
            <v-text-field
              v-model="form.email"
              type="email"
              placeholder="Masukkan email"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.email"
            />
          </div>

          <div>
            <p class="field-label">Telepon</p>
            <v-text-field
              v-model="form.telepon"
              placeholder="Masukkan nomor telepon"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.telepon"
            />
          </div>

          <div>
            <p class="field-label">Alamat</p>
            <v-text-field
              v-model="form.alamat"
              placeholder="Masukkan alamat"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.alamat"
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
        </div>

        <v-divider class="my-6" />

        <div class="form-actions">
          <v-btn
            variant="outlined"
            color="grey"
            rounded="lg"
            @click="router.push({ name: 'kasir.member.index' })"
          >
            Batal
          </v-btn>
          <v-btn type="submit" :loading="loading" rounded="lg" class="save-btn">
            <v-icon start>mdi-content-save</v-icon>
            Simpan
          </v-btn>
        </div>
      </form>
    </v-card-text>
  </v-card>
</template>

<script setup lang="ts">
import { member } from '@/api'
import { useRouter, useRoute } from 'vue-router'
import { useForm } from '@/composables/useForm'

const router = useRouter()
const route = useRoute()
const id = route.params.id

const { form, errors, loading, fetchLoading, fetchData, submit } = useForm({
  nama_member: '',
  email: '',
  telepon: '',
  alamat: '',
  tanggal_lahir: '',
})

fetchData(
  () => member.get(String(id)),
  (data) => ({
    nama_member: data.nama_member,
    email: data.email ?? '',
    telepon: data.telepon ?? '',
    alamat: data.alamat ?? '',
    tanggal_lahir: data.tanggal_lahir ?? '',
  }),
)

const update = () =>
  submit(() => member.update(String(id), form), 'Berhasil Edit Member!', 'kasir.member.index')
</script>
