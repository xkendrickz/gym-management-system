<template>
  <v-autocomplete
    v-model="model"
    :items="items"
    :loading="loading"
    item-title="label"
    item-value="id_member"
    placeholder="Ketik nama atau nomor member"
    variant="outlined"
    density="comfortable"
    no-filter
    :error-messages="errorMessages"
    no-data-text="Member tidak ditemukan"
    @update:search="onSearch"
  />
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/lib/axios'
import type { Envelope, Member } from '@/api/types'

// The member list is paginated, so pick a member by searching the API
defineProps<{ errorMessages?: string | string[] }>()
const model = defineModel<number | string | null>()

const items = ref<(Member & { label: string })[]>([])
const loading = ref(false)
let timer: ReturnType<typeof setTimeout> | undefined

async function load(search = '') {
  loading.value = true
  try {
    const res = await api.get<Envelope<Member[]>>('/member', {
      params: { search: search || undefined, per_page: 20 },
    })
    items.value = res.data.data.map((m) => ({ ...m, label: `${m.member_id} · ${m.nama_member}` }))
  } catch {
    items.value = []
  } finally {
    loading.value = false
  }
}

function onSearch(search: string) {
  clearTimeout(timer)
  timer = setTimeout(() => load(search), 300)
}

onMounted(() => load())
</script>
