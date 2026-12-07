<script setup lang="ts">
definePageMeta({
  layout: 'auth',
})

useHead({
  title: 'Masuk | LabaRugi',
})

const { login } = useAuth()
const email = ref('')
const password = ref('')
const submitting = ref(false)
const errorMessage = ref('')
const fieldErrors = ref<Record<string, string>>({})

function fillDemoAccount() {
  email.value = 'admin@example.com'
  password.value = 'password'
  errorMessage.value = ''
  fieldErrors.value = {}
}

async function onSubmit() {
  errorMessage.value = ''
  fieldErrors.value = {}
  submitting.value = true

  try {
    await login(email.value.trim(), password.value)
    await navigateTo('/dashboard')
  } catch (err) {
    errorMessage.value = extractApiError(err, 'Login gagal. Periksa kembali email dan password Anda.')
    fieldErrors.value = extractFieldErrors(err)
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <div class="grid w-full grid-cols-1 items-center gap-8 lg:grid-cols-12 lg:gap-12">
    <section class="lg:col-span-7">
      <div class="mb-6 inline-flex items-center gap-2.5 text-2xl font-bold tracking-tight text-ink">
        <svg class="h-8 w-8 shrink-0" viewBox="0 0 32 32" fill="none" aria-hidden="true">
          <path d="M16 2L19.8 12.2L30 16L19.8 19.8L16 30L12.2 19.8L2 16L12.2 12.2L16 2Z" fill="#191A23" />
        </svg>
        <span>LabaRugi</span>
      </div>

      <h1 class="text-3xl font-bold leading-tight tracking-tight text-ink sm:text-5xl">
        Laporan <span class="pos-highlight">Profit/Loss</span> bulanan berbasis Chart of Account.
      </h1>

      <p class="mt-5 max-w-xl text-base leading-relaxed text-muted sm:text-lg">
        Kelola kategori COA, kode akun, dan transaksi pemasukan maupun pengeluaran dalam satu aplikasi, lalu unduh rekap laba rugi bulanan ke format Excel.
      </p>

      <div class="pos-card-dark mt-8 p-5 sm:p-6">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
          <div>
            <p class="text-sm font-semibold text-limebrand">Akun Seeder Lokal</p>
            <p class="mt-1 text-sm text-[#D6D7E0]">
              Email: <code class="font-mono text-white">admin@example.com</code> | Password: <code class="font-mono text-white">password</code>
            </p>
          </div>
          <button
            type="button"
            class="pos-btn-lime shrink-0"
            @click="fillDemoAccount"
          >
            Isi Akun Seeder
          </button>
        </div>
      </div>
    </section>

    <section class="lg:col-span-5">
      <div class="pos-card p-6 sm:p-8">
        <h2 class="text-2xl font-bold text-ink">Masuk Akun</h2>
        <p class="mt-1.5 text-sm text-muted">
          Gunakan kredensial terdaftar untuk mengakses data keuangan.
        </p>

        <StatusBanner
          v-if="errorMessage"
          type="error"
          :message="errorMessage"
          class="mt-5"
          @dismiss="errorMessage = ''"
        />

        <form class="mt-6 space-y-4" @submit.prevent="onSubmit">
          <div>
            <label for="login-email" class="pos-label">Alamat Email</label>
            <input
              id="login-email"
              v-model="email"
              type="email"
              autocomplete="email"
              required
              placeholder="email@example.com"
              class="pos-input"
              :aria-invalid="Boolean(fieldErrors.email)"
            >
            <p v-if="fieldErrors.email" class="mt-1.5 text-xs font-medium text-expense">
              {{ fieldErrors.email }}
            </p>
          </div>

          <div>
            <label for="login-password" class="pos-label">Password</label>
            <input
              id="login-password"
              v-model="password"
              type="password"
              autocomplete="current-password"
              required
              placeholder="Masukkan password"
              class="pos-input"
              :aria-invalid="Boolean(fieldErrors.password)"
            >
            <p v-if="fieldErrors.password" class="mt-1.5 text-xs font-medium text-expense">
              {{ fieldErrors.password }}
            </p>
          </div>

          <button
            type="submit"
            class="pos-btn-primary mt-2 w-full"
            :disabled="submitting"
          >
            {{ submitting ? 'Memproses login...' : 'Masuk ke Dashboard' }}
          </button>
        </form>

        <p class="mt-5 text-center text-sm text-muted">
          Belum punya akun?
          <NuxtLink to="/register" class="font-semibold text-ink underline underline-offset-4 hover:text-income">
            Daftar di sini
          </NuxtLink>
        </p>
      </div>
    </section>
  </div>
</template>
