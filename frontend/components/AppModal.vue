<script setup lang="ts">
const props = defineProps<{
  open: boolean
  title: string
  subtitle?: string
}>()

const emit = defineEmits<{
  close: []
}>()

function onKeydown(e: KeyboardEvent) {
  if (e.key === 'Escape' && props.open) {
    emit('close')
  }
}

onMounted(() => {
  window.addEventListener('keydown', onKeydown)
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', onKeydown)
})
</script>

<template>
  <Teleport to="body">
    <div
      v-if="open"
      class="fixed inset-0 z-50 flex items-center justify-center bg-ink/50 p-4"
      role="dialog"
      aria-modal="true"
      :aria-labelledby="'modal-title-' + title.toLowerCase().replace(/\s+/g, '-')"
      @click.self="emit('close')"
    >
      <div class="pos-card max-h-[90dvh] w-full max-w-lg overflow-y-auto p-6">
        <div class="mb-5 flex items-start justify-between gap-4">
          <div>
            <h2
              :id="'modal-title-' + title.toLowerCase().replace(/\s+/g, '-')"
              class="text-xl font-bold text-ink"
            >
              <span class="pos-highlight">{{ title }}</span>
            </h2>
            <p v-if="subtitle" class="mt-2 text-sm text-muted">
              {{ subtitle }}
            </p>
          </div>
          <button
            type="button"
            class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-[12px] border border-ink bg-surface text-ink hover:bg-limebrand"
            aria-label="Tutup dialog"
            @click="emit('close')"
          >
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18" />
            </svg>
          </button>
        </div>

        <slot />
      </div>
    </div>
  </Teleport>
</template>
