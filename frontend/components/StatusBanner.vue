<script setup lang="ts">
defineProps<{
  type: 'success' | 'error' | 'info'
  message: string
}>()

const emit = defineEmits<{
  dismiss: []
}>()
</script>

<template>
  <div
    v-if="message"
    role="status"
    class="flex items-start justify-between gap-3 rounded-[16px] border border-ink px-4 py-3 text-sm font-medium"
    :class="{
      'bg-income-soft text-income': type === 'success',
      'bg-expense-soft text-expense': type === 'error',
      'bg-surface text-ink': type === 'info',
    }"
  >
    <div class="flex items-start gap-2.5">
      <svg
        v-if="type === 'success'"
        class="mt-0.5 h-5 w-5 shrink-0"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="2.2"
        aria-hidden="true"
      >
        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
      </svg>
      <svg
        v-else-if="type === 'error'"
        class="mt-0.5 h-5 w-5 shrink-0"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="2.2"
        aria-hidden="true"
      >
        <circle cx="12" cy="12" r="9" />
        <path stroke-linecap="round" d="M12 8v5M12 16h.01" />
      </svg>
      <svg
        v-else
        class="mt-0.5 h-5 w-5 shrink-0"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="2.2"
        aria-hidden="true"
      >
        <circle cx="12" cy="12" r="9" />
        <path stroke-linecap="round" d="M12 11v5M12 8h.01" />
      </svg>
      <span>{{ message }}</span>
    </div>

    <button
      type="button"
      class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] border border-current/30 text-current hover:bg-black/5"
      aria-label="Tutup pemberitahuan"
      @click="emit('dismiss')"
    >
      <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18" />
      </svg>
    </button>
  </div>
</template>
