<template>
  <div class="page-header">
    <h1 class="page-title">Ubah data member</h1>
    <p class="page-subtitle">Perbarui data diri, kontak dan password member.</p>
  </div>

  <v-card class="form-card">
    <v-card-text class="pa-6">
      <div v-if="fetchLoading" class="d-flex justify-center pa-8">
        <v-progress-circular indeterminate color="primary" />
      </div>

      <form v-else @submit.prevent="update">
        <div class="form-grid">
          <div>
            <label class="field-label" for="f-nama-member">Nama member</label>
            <v-text-field
              id="f-nama-member"
              v-model="form.nama_member"
              placeholder="Masukkan nama member"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.nama_member"
            />
          </div>

          <div>
            <label class="field-label" for="f-email">Email</label>
            <v-text-field
              id="f-email"
              v-model="form.email"
              type="email"
              placeholder="Masukkan email"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.email"
            />
          </div>

          <div>
            <label class="field-label" for="f-telepon">Telepon</label>
            <v-text-field
              id="f-telepon"
              v-model="form.telepon"
              placeholder="Masukkan nomor telepon"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.telepon"
            />
          </div>

          <div>
            <label class="field-label" for="f-alamat">Alamat</label>
            <v-text-field
              id="f-alamat"
              v-model="form.alamat"
              placeholder="Masukkan alamat"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.alamat"
            />
          </div>

          <div>
            <label class="field-label" for="f-tanggal-lahir">Tanggal lahir</label>
            <v-text-field
              id="f-tanggal-lahir"
              v-model="form.tanggal_lahir"
              type="date"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.tanggal_lahir"
            />
          </div>

          <div>
            <label class="field-label" for="f-password-baru">Password baru</label>
            <v-text-field
              id="f-password-baru"
              v-model="form.password"
              :type="showPassword ? 'text' : 'password'"
              autocomplete="new-password"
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
            color="muted"
            rounded="lg"
            @click="kembaliKe(router, 'kasir.member.index')"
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
import { ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useForm } from '@/composables/useForm'
import { kembaliKe } from '@/lib/kembali'

const router = useRouter()
const route = useRoute()
const id = route.params.id
const showPassword = ref(false)

const { form, errors, loading, fetchLoading, fetchData, submit } = useForm({
  nama_member: '',
  email: '',
  telepon: '',
  alamat: '',
  tanggal_lahir: '',
  password: '',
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
  submit(() => member.update(String(id), form), 'Data member diperbarui.', 'kasir.member.index')
</script>
