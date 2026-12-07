<script setup lang="ts">
const route = useRoute()
const { user, logout } = useAuth()
const mobileMenuOpen = ref(false)
const loggingOut = ref(false)

const navLinks = [
  { to: '/dashboard', label: 'Dashboard' },
  { to: '/coa-categories', label: 'Kategori COA' },
  { to: '/coas', label: 'COA' },
  { to: '/transactions', label: 'Transaksi' },
  { to: '/reports/profit-loss', label: 'Laporan Profit/Loss' },
]

watch(() => route.path, () => {
  mobileMenuOpen.value = false
})

function onKeydown(e: KeyboardEvent) {
  if (e.key === 'Escape' && mobileMenuOpen.value) {
    mobileMenuOpen.value = false
  }
}

onMounted(() => {
  window.addEventListener('keydown', onKeydown)
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', onKeydown)
})

async function handleLogout() {
  loggingOut.value = true
  try {
    await logout()
  } finally {
    loggingOut.value = false
  }
}
</script>

<template>
  <div class="flex min-h-[100dvh] flex-col bg-white text-ink">
    <a
      href="#main-content"
      class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-[12px] focus:border focus:border-ink focus:bg-limebrand focus:px-4 focus:py-2 focus:font-semibold focus:text-ink"
    >
      Lewati ke konten utama
    </a>

    <header class="sticky top-0 z-30 border-b border-ink bg-white">
      <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3.5 sm:px-6 lg:px-8">
        <NuxtLink
          to="/dashboard"
          class="inline-flex min-h-[44px] items-center gap-2.5 rounded-[12px] pr-2 text-xl font-bold tracking-tight text-ink"
        >
          <svg class="h-7 w-7 shrink-0" viewBox="0 0 32 32" fill="none" aria-hidden="true">
            <path d="M16 2L19.8 12.2L30 16L19.8 19.8L16 30L12.2 19.8L2 16L12.2 12.2L16 2Z" fill="#191A23" />
          </svg>
          <span>LabaRugi</span>
        </NuxtLink>

        <nav aria-label="Navigasi utama" class="hidden items-center gap-1.5 lg:flex">
          <NuxtLink
            v-for="item in navLinks"
            :key="item.to"
            :to="item.to"
            class="inline-flex min-h-[44px] items-center rounded-[12px] px-3.5 py-2 text-sm font-medium transition-colors"
            :class="route.path === item.to
              ? 'border border-ink bg-limebrand font-semibold text-ink shadow-brutal-sm'
              : 'border border-transparent text-ink hover:border-ink/30 hover:bg-surface'"
          >
            {{ item.label }}
          </NuxtLink>
        </nav>

        <div class="hidden items-center gap-3 lg:flex">
          <span v-if="user" class="text-sm font-medium text-muted">
            {{ user.name }}
          </span>
          <button
            type="button"
            class="pos-btn-outline"
            :disabled="loggingOut"
            @click="handleLogout"
          >
            {{ loggingOut ? 'Keluar...' : 'Keluar' }}
          </button>
        </div>

        <button
          type="button"
          class="pos-btn-outline lg:hidden"
          :aria-expanded="mobileMenuOpen"
          aria-controls="mobile-nav-drawer"
          @click="mobileMenuOpen = !mobileMenuOpen"
        >
          <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <path v-if="!mobileMenuOpen" stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" />
            <path v-else stroke-linecap="round" d="M6 6l12 12M18 6L6 18" />
          </svg>
          <span>{{ mobileMenuOpen ? 'Tutup' : 'Menu' }}</span>
        </button>
      </div>

      <nav
        v-if="mobileMenuOpen"
        id="mobile-nav-drawer"
        aria-label="Navigasi mobile"
        class="border-t border-ink bg-surface px-4 py-4 lg:hidden"
      >
        <div class="flex flex-col gap-2">
          <NuxtLink
            v-for="item in navLinks"
            :key="item.to"
            :to="item.to"
            class="inline-flex min-h-[44px] items-center rounded-[12px] border px-4 py-2.5 text-sm font-medium"
            :class="route.path === item.to
              ? 'border-ink bg-limebrand font-semibold text-ink shadow-brutal-sm'
              : 'border-ink/20 bg-white text-ink'"
          >
            {{ item.label }}
          </NuxtLink>
        </div>

        <div class="mt-4 flex items-center justify-between gap-3 border-t border-ink/20 pt-4">
          <span v-if="user" class="text-sm font-medium text-muted">
            {{ user.name }} ({{ user.email }})
          </span>
          <button
            type="button"
            class="pos-btn-primary shrink-0"
            :disabled="loggingOut"
            @click="handleLogout"
          >
            {{ loggingOut ? 'Keluar...' : 'Keluar' }}
          </button>
        </div>
      </nav>
    </header>

    <main id="main-content" class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
      <slot />
    </main>

    <footer class="mx-auto mt-10 w-full max-w-7xl px-4 sm:px-6 lg:px-8">
      <div class="flex flex-col gap-4 rounded-t-[20px] border border-b-0 border-ink bg-ink px-5 py-5 text-sm text-white sm:flex-row sm:items-center sm:justify-between sm:rounded-t-[24px] sm:px-6">
        <div class="flex flex-col gap-0.5 sm:flex-row sm:items-center sm:gap-3">
          <span class="text-base font-bold tracking-tight text-limebrand">LabaRugi</span>
          <span class="text-xs text-[#D6D7E0] sm:text-sm">Laporan Profit/Loss Berbasis COA</span>
        </div>

        <nav aria-label="Tautan footer" class="grid grid-cols-2 gap-2 border-t border-white/15 pt-3.5 sm:flex sm:items-center sm:gap-5 sm:border-t-0 sm:pt-0">
          <NuxtLink
            to="/transactions"
            class="inline-flex min-h-[44px] items-center justify-center rounded-[12px] border border-white/20 px-3 text-xs font-medium text-white transition-colors hover:border-limebrand hover:text-limebrand sm:min-h-[44px] sm:border-0 sm:px-0 sm:text-sm sm:text-[#D6D7E0] sm:underline-offset-4 sm:hover:underline"
          >
            Transaksi
          </NuxtLink>
          <NuxtLink
            to="/reports/profit-loss"
            class="inline-flex min-h-[44px] items-center justify-center rounded-[12px] border border-white/20 px-3 text-xs font-medium text-white transition-colors hover:border-limebrand hover:text-limebrand sm:min-h-[44px] sm:border-0 sm:px-0 sm:text-sm sm:text-[#D6D7E0] sm:underline-offset-4 sm:hover:underline"
          >
            Laporan Profit/Loss
          </NuxtLink>
        </nav>
      </div>
    </footer>
  </div>
</template>
