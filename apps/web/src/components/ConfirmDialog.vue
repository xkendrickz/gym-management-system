<template>
  <v-dialog v-model="open" max-width="440">
    <v-card class="dialog-card">
      <v-card-text class="pa-6">
        <h2 class="dialog-title mb-4">{{ title }}</h2>
        <slot />
      </v-card-text>
      <v-card-actions class="px-6 pb-6 pt-0">
        <v-spacer />
        <v-btn variant="outlined" color="muted" rounded="lg" @click="open = false">
          {{ confirmLabel ? 'Batal' : 'Tutup' }}
        </v-btn>
        <v-btn
          v-if="confirmLabel"
          :class="{ 'save-btn': !danger }"
          :color="danger ? 'error' : undefined"
          variant="flat"
          rounded="lg"
          :loading="loading"
          @click="emit('confirm')"
        >
          {{ confirmLabel }}
        </v-btn>
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>

<script setup lang="ts">
// Asks before a step that can't be undone. The slot says what will happen;
// without a confirmLabel the dialog only explains why it can't be done.
defineProps<{ title: string; confirmLabel?: string; danger?: boolean; loading?: boolean }>()
const emit = defineEmits<{ confirm: [] }>()
const open = defineModel<boolean>({ required: true })
</script>
