<script setup lang="ts">
import type { CategoryType, CoaCategory } from '~/types/api'

useHead({
  title: 'Kategori COA | LabaRugi',
})

const { request } = useApi()
const cache = useAppCache()

const categories = ref<CoaCategory[]>([])
const loading = ref(true)
const errorMessage = ref('')
const banner = ref<{ type: 'success' | 'error' | 'info'; message: string } | null>(null)

const search = ref('')
const typeFilter = ref<'' | CategoryType>('')

const formModalOpen = ref(false)
const editingItem = ref<CoaCategory | null>(null)
const formName = ref('')
const formType = ref<CategoryType>('income')
const formErrors = ref<Record<string, string>>({})
const saving = ref(false)

const deleteTarget = ref<CoaCategory | null>(null)
const deleting = ref(false)

async function fetchCategories() {
  const isDefault = !search.value.trim() && !typeFilter.value
  const cached = isDefault ? cache.get<CoaCategory[]>('categories:all') : null
  if (cached) {
    categories.value = cached
    loading.value = false
  } else {
    loading.value = true
  }
  errorMessage.value = ''

  try {
    const res = await request<{ data: CoaCategory[] }>('/coa-categories', {
      query: {
        search: search.value.trim() || undefined,
        type: typeFilter.value || undefined,
      },
    })
    categories.value = res.data
    if (isDefault) cache.set('categories:all', res.data)
  } catch (err) {
    if (!cached) {
      errorMessage.value = extractApiError(err, 'Gagal memuat daftar kategori COA.')
    }
  } finally {
    loading.value = false
  }
}

onMounted(fetchCategories)

let searchTimer: ReturnType<typeof setTimeout> | null = null
watch([search, typeFilter], () => {
  if (searchTimer) clearTimeout(searchTimer)
  searchTimer = setTimeout(fetchCategories, 200)
})

function openCreate() {
  editingItem.value = null
  formName.value = ''
  formType.value = 'income'
  formErrors.value = {}
  formModalOpen.value = true
}

function openEdit(item: CoaCategory) {
  editingItem.value = item
  formName.value = item.name
  formType.value = item.type
  formErrors.value = {}
  formModalOpen.value = true
}

async function saveCategory() {
  saving.value = true
  formErrors.value = {}

  try {
    if (editingItem.value) {
      await request(`/coa-categories/${editingItem.value.id}`, {
        method: 'PUT',
        body: { name: formName.value.trim(), type: formType.value },
      })
      banner.value = { type: 'success', message: `Kategori "${formName.value.trim()}" berhasil diperbarui.` }
    } else {
      await request('/coa-categories', {
        method: 'POST',
        body: { name: formName.value.trim(), type: formType.value },
      })
      banner.value = { type: 'success', message: `Kategori "${formName.value.trim()}" berhasil ditambahkan.` }
    }

    formModalOpen.value = false
    cache.invalidate('categories:')
    cache.invalidate('report:')
    cache.invalidate('dashboard:')
    await fetchCategories()
  } catch (err) {
    formErrors.value = extractFieldErrors(err)
    if (Object.keys(formErrors.value).length === 0) {
      banner.value = { type: 'error', message: extractApiError(err, 'Gagal menyimpan kategori.') }
    }
  } finally {
    saving.value = false
  }
}

async function confirmDelete() {
  if (!deleteTarget.value) return
  deleting.value = true

  try {
    const res = await request<{ message: string }>(`/coa-categories/${deleteTarget.value.id}`, {
      method: 'DELETE',
    })
    banner.value = { type: 'success', message: res.message || 'Kategori COA berhasil dihapus.' }
    deleteTarget.value = null
    cache.invalidate('categories:')
    cache.invalidate('report:')
    cache.invalidate('dashboard:')
    await fetchCategories()
  } catch (err) {
    banner.value = { type: 'error', message: extractApiError(err, 'Kategori tidak dapat dihapus.') }
    deleteTarget.value = null
  } finally {
    deleting.value = false
  }
}

function resetFilters() {
  search.value = ''
  typeFilter.value = ''
}
</script>

<template>
  <div class="space-y-6">
    <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
      <div>
        <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-4xl">
          <span class="pos-highlight">Kategori COA</span>
        </h1>
        <p class="mt-2 text-sm text-muted sm:text-base">
          Kelompokkan akun Chart of Account ke tipe Income (pemasukan) atau Expense (pengeluaran).
        </p>
      </div>

      <button type="button" class="pos-btn-lime self-start sm:self-auto" @click="openCreate">
        + Tambah Kategori
      </button>
    </section>

    <StatusBanner
      v-if="banner"
      :type="banner.type"
      :message="banner.message"
      @dismiss="banner = null"
    />

    <section class="pos-card-muted p-4 sm:p-5">
      <div class="grid grid-cols-1 gap-3 sm:grid-cols-12">
        <div class="sm:col-span-6">
          <label for="cat-search" class="pos-label">Cari Kategori</label>
          <input
            id="cat-search"
            v-model="search"
            type="search"
            placeholder="Ketik nama kategori..."
            class="pos-input"
          >
        </div>

        <div class="sm:col-span-4">
          <label for="cat-type-filter" class="pos-label">Filter Tipe</label>
          <select id="cat-type-filter" v-model="typeFilter" class="pos-input">
            <option value="">Semua Tipe</option>
            <option value="income">Income</option>
            <option value="expense">Expense</option>
          </select>
        </div>

        <div class="flex items-end sm:col-span-2">
          <button
            v-if="search || typeFilter"
            type="button"
            class="pos-btn-outline w-full"
            @click="resetFilters"
          >
            Reset
          </button>
        </div>
      </div>
    </section>

    <div v-if="errorMessage" class="pos-card p-6">
      <p class="font-semibold text-expense">{{ errorMessage }}</p>
      <button type="button" class="pos-btn-primary mt-4" @click="fetchCategories">
        Coba Muat Ulang
      </button>
    </div>

    <div v-else-if="loading" class="pos-card p-8 text-center">
      <p class="font-semibold text-ink">Memuat daftar kategori COA...</p>
    </div>

    <div v-else-if="categories.length === 0" class="pos-card p-8 text-center">
      <p class="text-base font-semibold text-ink">
        {{ search || typeFilter ? 'Tidak ada kategori yang cocok dengan filter.' : 'Belum ada kategori COA.' }}
      </p>
      <p class="mt-1 text-sm text-muted">
        {{ search || typeFilter ? 'Ubah kata kunci pencarian atau reset filter tipe.' : 'Buat kategori pertama agar bisa dipakai saat menambah akun COA.' }}
      </p>
      <div class="mt-4 flex justify-center gap-3">
        <button v-if="search || typeFilter" type="button" class="pos-btn-outline" @click="resetFilters">
          Reset Filter
        </button>
        <button type="button" class="pos-btn-primary" @click="openCreate">
          Tambah Kategori
        </button>
      </div>
    </div>

    <template v-else>
      <div class="pos-card hidden overflow-hidden md:block">
        <table class="w-full border-collapse text-left text-sm">
          <thead>
            <tr class="border-b border-ink bg-ink text-white">
              <th class="px-5 py-3.5 font-semibold">Nama Kategori</th>
              <th class="px-5 py-3.5 font-semibold">Tipe</th>
              <th class="px-5 py-3.5 text-right font-semibold">Jumlah COA</th>
              <th class="px-5 py-3.5 text-right font-semibold">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-ink/15">
            <tr v-for="item in categories" :key="item.id" class="hover:bg-surface/70">
              <td class="px-5 py-3.5 font-semibold text-ink">{{ item.name }}</td>
              <td class="px-5 py-3.5">
                <span
                  class="inline-block rounded-[7px] border border-ink/25 px-2.5 py-0.5 text-xs font-semibold uppercase"
                  :class="item.type === 'income' ? 'bg-income-soft text-income' : 'bg-expense-soft text-expense'"
                >
                  {{ item.type }}
                </span>
              </td>
              <td class="tabular-nums-strict px-5 py-3.5 text-right font-medium text-ink">
                {{ item.coas_count ?? 0 }} akun
              </td>
              <td class="px-5 py-3.5">
                <div class="flex justify-end gap-2">
                  <button type="button" class="pos-btn-outline" @click="openEdit(item)">
                    Edit
                  </button>
                  <button type="button" class="pos-btn-danger" @click="deleteTarget = item">
                    Hapus
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="space-y-3 md:hidden">
        <article v-for="item in categories" :key="item.id" class="pos-card p-4">
          <div class="flex items-start justify-between gap-3">
            <div>
              <h2 class="text-base font-bold text-ink">{{ item.name }}</h2>
              <p class="mt-1 text-xs text-muted">{{ item.coas_count ?? 0 }} akun COA terhubung</p>
            </div>
            <span
              class="inline-block rounded-[7px] border border-ink/25 px-2.5 py-0.5 text-xs font-semibold uppercase"
              :class="item.type === 'income' ? 'bg-income-soft text-income' : 'bg-expense-soft text-expense'"
            >
              {{ item.type }}
            </span>
          </div>
          <div class="mt-4 flex gap-2">
            <button type="button" class="pos-btn-outline flex-1" @click="openEdit(item)">
              Edit
            </button>
            <button type="button" class="pos-btn-danger flex-1" @click="deleteTarget = item">
              Hapus
            </button>
          </div>
        </article>
      </div>
    </template>

    <AppModal
      :open="formModalOpen"
      :title="editingItem ? 'Edit Kategori COA' : 'Tambah Kategori COA'"
      @close="formModalOpen = false"
    >
      <form class="space-y-4" @submit.prevent="saveCategory">
        <div>
          <label for="form-cat-name" class="pos-label">Nama Kategori</label>
          <input
            id="form-cat-name"
            v-model="formName"
            type="text"
            maxlength="100"
            required
            placeholder="Contoh: Operational Expense"
            class="pos-input"
          >
          <p v-if="formErrors.name" class="mt-1.5 text-xs font-medium text-expense">
            {{ formErrors.name }}
          </p>
        </div>

        <div>
          <label for="form-cat-type" class="pos-label">Tipe Kategori</label>
          <select id="form-cat-type" v-model="formType" class="pos-input" required>
            <option value="income">Income (Pemasukan)</option>
            <option value="expense">Expense (Pengeluaran)</option>
          </select>
          <p v-if="formErrors.type" class="mt-1.5 text-xs font-medium text-expense">
            {{ formErrors.type }}
          </p>
        </div>

        <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
          <button type="button" class="pos-btn-outline" @click="formModalOpen = false">
            Batal
          </button>
          <button type="submit" class="pos-btn-primary" :disabled="saving">
            {{ saving ? 'Menyimpan...' : (editingItem ? 'Simpan Perubahan' : 'Simpan Kategori') }}
          </button>
        </div>
      </form>
    </AppModal>

    <AppModal
      :open="Boolean(deleteTarget)"
      title="Hapus Kategori COA"
      @close="deleteTarget = null"
    >
      <p class="text-sm leading-relaxed text-ink">
        Yakin ingin menghapus kategori <strong>{{ deleteTarget?.name }}</strong>?
        Kategori yang masih dipakai oleh COA tidak dapat dihapus.
      </p>
      <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        <button type="button" class="pos-btn-outline" @click="deleteTarget = null">
          Batal
        </button>
        <button type="button" class="pos-btn-danger" :disabled="deleting" @click="confirmDelete">
          {{ deleting ? 'Menghapus...' : 'Ya, Hapus Kategori' }}
        </button>
      </div>
    </AppModal>
  </div>
</template>
