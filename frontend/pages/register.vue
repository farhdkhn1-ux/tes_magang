<script setup lang="ts">
definePageMeta({
  layout: 'auth',
})

useHead({
  title: 'Daftar Akun | LabaRugi',
})

const { register } = useAuth()
const name = ref('')
const email = ref('')
const password = ref('')
const passwordConfirmation = ref('')
const submitting = ref(false)
const errorMessage = ref('')
const fieldErrors = ref<Record<string, string>>({})

async function onSubmit() {
  errorMessage.value = ''
  fieldErrors.value = {}
  submitting.value = true

  try {
    await register(name.value.trim(), email.value.trim(), password.value, passwordConfirmation.value)
    await navigateTo('/dashboard')
  } catch (err) {
    errorMessage.value = extractApiError(err, 'Registrasi gagal. Periksa kembali data yang Anda masukkan.')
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
        Buat akun untuk mengelola <span class="pos-highlight">Profit/Loss</span> COA Anda.
      </h1>

      <p class="mt-5 max-w-xl text-base leading-relaxed text-muted sm:text-lg">
        Daftarkan akun baru untuk mengakses dashboard keuangan, mengelola kategori dan kode akun COA, mencatat transaksi, serta mengekspor laporan bulanan ke Excel.
      </p>

      <div class="pos-card-muted mt-8 p-5 sm:p-6">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
          <div>
            <p class="text-sm font-semibold text-ink">Sudah punya akun?</p>
            <p class="mt-1 text-sm text-muted">
              Masuk dengan akun terdaftar atau gunakan akun seeder di halaman login.
            </p>
          </div>
          <NuxtLink to="/login" class="pos-btn-outline shrink-0">
            Ke Halaman Masuk
          </NuxtLink>
        </div>
      </div>
    </section>

    <section class="lg:col-span-5">
      <div class="pos-card p-6 sm:p-8">
        <h2 class="text-2xl font-bold text-ink">Daftar Akun Baru</h2>
        <p class="mt-1.5 text-sm text-muted">
          Lengkapi data berikut untuk membuat akun pengguna.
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
            <label for="register-name" class="pos-label">Nama Lengkap</label>
            <input
              id="register-name"
              v-model="name"
              type="text"
              autocomplete="name"
              maxlength="100"
              required
              placeholder="Nama Anda"
              class="pos-input"
              :aria-invalid="Boolean(fieldErrors.name)"
            >
            <p v-if="fieldErrors.name" class="mt-1.5 text-xs font-medium text-expense">
              {{ fieldErrors.name }}
            </p>
          </div>

          <div>
            <label for="register-email" class="pos-label">Alamat Email</label>
            <input
              id="register-email"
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
            <label for="register-password" class="pos-label">Password (min. 6 karakter)</label>
            <input
              id="register-password"
              v-model="password"
              type="password"
              autocomplete="new-password"
              minlength="6"
              required
              placeholder="Buat password"
              class="pos-input"
              :aria-invalid="Boolean(fieldErrors.password)"
            >
            <p v-if="fieldErrors.password" class="mt-1.5 text-xs font-medium text-expense">
              {{ fieldErrors.password }}
            </p>
          </div>

          <div>
            <label for="register-password-confirm" class="pos-label">Konfirmasi Password</label>
            <input
              id="register-password-confirm"
              v-model="passwordConfirmation"
              type="password"
              autocomplete="new-password"
              minlength="6"
              required
              placeholder="Ulangi password"
              class="pos-input"
            >
          </div>

          <button
            type="submit"
            class="pos-btn-primary mt-2 w-full"
            :disabled="submitting"
          >
            {{ submitting ? 'Mendaftarkan akun...' : 'Buat Akun Baru' }}
          </button>
        </form>

        <p class="mt-5 text-center text-sm text-muted">
          Sudah punya akun?
          <NuxtLink to="/login" class="font-semibold text-ink underline underline-offset-4 hover:text-income">
            Masuk di sini
          </NuxtLink>
        </p>
      </div>
    </section>
  </div>
</template>
