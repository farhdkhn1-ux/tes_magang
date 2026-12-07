<script setup lang="ts">
import type { Coa, CoaCategory } from '~/types/api'

useHead({
  title: 'Chart of Account (COA) | LabaRugi',
})

const { request } = useApi()
const cache = useAppCache()

const coas = ref<Coa[]>([])
const categories = ref<CoaCategory[]>([])
const loading = ref(true)
const errorMessage = ref('')
const banner = ref<{ type: 'success' | 'error' | 'info'; message: string } | null>(null)

const search = ref('')
const categoryFilter = ref('')

const formModalOpen = ref(false)
const editingItem = ref<Coa | null>(null)
const formCode = ref('')
const formName = ref('')
const formCategoryId = ref<number | ''>('')
const formErrors = ref<Record<string, string>>({})
const saving = ref(false)

const deleteTarget = ref<Coa | null>(null)
const deleting = ref(false)

async function fetchCategories() {
  const cached = cache.get<CoaCategory[]>('categories:all')
  if (cached) {
    categories.value = cached
    return
  }
  const res = await request<{ data: CoaCategory[] }>('/coa-categories')
  categories.value = res.data
  cache.set('categories:all', res.data)
}

async function fetchCoas() {
  const isDefault = !search.value.trim() && !categoryFilter.value
  const cached = isDefault ? cache.get<Coa[]>('coas:all') : null
  if (cached) {
    coas.value = cached
    loading.value = false
  } else {
    loading.value = true
  }
  errorMessage.value = ''

  try {
    const res = await request<{ data: Coa[] }>('/coas', {
      query: {
        search: search.value.trim() || undefined,
        coa_category_id: categoryFilter.value || undefined,
      },
    })
    coas.value = res.data
    if (isDefault) cache.set('coas:all', res.data)
  } catch (err) {
    if (!cached) {
      errorMessage.value = extractApiError(err, 'Gagal memuat daftar COA.')
    }
  } finally {
    loading.value = false
  }
}

onMounted(async () => {
  try {
    await Promise.all([fetchCategories(), fetchCoas()])
  } catch (err) {
    errorMessage.value = extractApiError(err, 'Gagal memuat data awal COA.')
    loading.value = false
  }
})

let searchTimer: ReturnType<typeof setTimeout> | null = null
watch([search, categoryFilter], () => {
  if (searchTimer) clearTimeout(searchTimer)
  searchTimer = setTimeout(fetchCoas, 200)
})

function openCreate() {
  editingItem.value = null
  formCode.value = ''
  formName.value = ''
  formCategoryId.value = categories.value[0]?.id ?? ''
  formErrors.value = {}
  formModalOpen.value = true
}

function openEdit(item: Coa) {
  editingItem.value = item
  formCode.value = item.code
  formName.value = item.name
  formCategoryId.value = item.coa_category_id
  formErrors.value = {}
  formModalOpen.value = true
}

async function saveCoa() {
  saving.value = true
  formErrors.value = {}

  const payload = {
    code: formCode.value.trim(),
    name: formName.value.trim(),
    coa_category_id: Number(formCategoryId.value),
  }

  try {
    if (editingItem.value) {
      await request(`/coas/${editingItem.value.id}`, {
        method: 'PUT',
        body: payload,
      })
      banner.value = { type: 'success', message: `COA ${payload.code} berhasil diperbarui.` }
    } else {
      await request('/coas', {
        method: 'POST',
        body: payload,
      })
      banner.value = { type: 'success', message: `COA ${payload.code} berhasil ditambahkan.` }
    }

    formModalOpen.value = false
    cache.invalidate('coas:')
    cache.invalidate('categories:')
    await fetchCoas()
  } catch (err) {
    formErrors.value = extractFieldErrors(err)
    if (Object.keys(formErrors.value).length === 0) {
      banner.value = { type: 'error', message: extractApiError(err, 'Gagal menyimpan COA.') }
    }
  } finally {
    saving.value = false
  }
}

async function confirmDelete() {
  if (!deleteTarget.value) return
  deleting.value = true

  try {
    const res = await request<{ message: string }>(`/coas/${deleteTarget.value.id}`, {
      method: 'DELETE',
    })
    banner.value = { type: 'success', message: res.message || 'COA berhasil dihapus.' }
    deleteTarget.value = null
    cache.invalidate('coas:')
    cache.invalidate('categories:')
    await fetchCoas()
  } catch (err) {
    banner.value = { type: 'error', message: extractApiError(err, 'COA tidak dapat dihapus.') }
    deleteTarget.value = null
  } finally {
    deleting.value = false
  }
}

function resetFilters() {
  search.value = ''
  categoryFilter.value = ''
}
</script>

<template>
  <div class="space-y-6">
    <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
      <div>
        <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-4xl">
          <span class="pos-highlight">Chart of Account</span>
        </h1>
        <p class="mt-2 text-sm text-muted sm:text-base">
          Daftar kode akun unik yang terhubung ke kategori COA untuk pencatatan transaksi.
        </p>
      </div>

      <button type="button" class="pos-btn-lime self-start sm:self-auto" @click="openCreate">
        + Tambah COA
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
          <label for="coa-search" class="pos-label">Cari Kode atau Nama COA</label>
          <input
            id="coa-search"
            v-model="search"
            type="search"
            placeholder="Contoh: 401 atau Bensin..."
            class="pos-input"
          >
        </div>

        <div class="sm:col-span-4">
          <label for="coa-cat-filter" class="pos-label">Filter Kategori</label>
          <select id="coa-cat-filter" v-model="categoryFilter" class="pos-input">
            <option value="">Semua Kategori</option>
            <option v-for="cat in categories" :key="cat.id" :value="String(cat.id)">
              {{ cat.name }} ({{ cat.type }})
            </option>
          </select>
        </div>

        <div class="flex items-end sm:col-span-2">
          <button
            v-if="search || categoryFilter"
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
      <button type="button" class="pos-btn-primary mt-4" @click="fetchCoas">
        Coba Muat Ulang
      </button>
    </div>

    <div v-else-if="loading" class="pos-card p-8 text-center">
      <p class="font-semibold text-ink">Memuat daftar Chart of Account...</p>
    </div>

    <div v-else-if="coas.length === 0" class="pos-card p-8 text-center">
      <p class="text-base font-semibold text-ink">
        {{ search || categoryFilter ? 'Tidak ada COA yang cocok dengan filter.' : 'Belum ada akun COA.' }}
      </p>
      <p class="mt-1 text-sm text-muted">
        {{ search || categoryFilter ? 'Ubah kata kunci pencarian atau pilih kategori lain.' : 'Tambahkan kode akun pertama agar transaksi bisa dicatat.' }}
      </p>
      <div class="mt-4 flex justify-center gap-3">
        <button v-if="search || categoryFilter" type="button" class="pos-btn-outline" @click="resetFilters">
          Reset Filter
        </button>
        <button type="button" class="pos-btn-primary" @click="openCreate">
          Tambah COA
        </button>
      </div>
    </div>

    <template v-else>
      <div class="pos-card hidden overflow-hidden md:block">
        <table class="w-full border-collapse text-left text-sm">
          <thead>
            <tr class="border-b border-ink bg-ink text-white">
              <th class="px-5 py-3.5 font-semibold">Kode</th>
              <th class="px-5 py-3.5 font-semibold">Nama COA</th>
              <th class="px-5 py-3.5 font-semibold">Kategori</th>
              <th class="px-5 py-3.5 text-right font-semibold">Transaksi</th>
              <th class="px-5 py-3.5 text-right font-semibold">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-ink/15">
            <tr v-for="item in coas" :key="item.id" class="hover:bg-surface/70">
              <td class="tabular-nums-strict px-5 py-3.5 font-bold text-ink">{{ item.code }}</td>
              <td class="px-5 py-3.5 font-medium text-ink">{{ item.name }}</td>
              <td class="px-5 py-3.5">
                <div class="flex flex-wrap items-center gap-2">
                  <span class="font-medium text-ink">{{ item.category?.name }}</span>
                  <span
                    v-if="item.category"
                    class="inline-block rounded-[7px] border border-ink/25 px-2 py-0.5 text-xs font-semibold uppercase"
                    :class="item.category.type === 'income' ? 'bg-income-soft text-income' : 'bg-expense-soft text-expense'"
                  >
                    {{ item.category.type }}
                  </span>
                </div>
              </td>
              <td class="tabular-nums-strict px-5 py-3.5 text-right text-muted">
                {{ item.transactions_count ?? 0 }}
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
        <article v-for="item in coas" :key="item.id" class="pos-card p-4">
          <div class="flex items-start justify-between gap-3">
            <div>
              <p class="tabular-nums-strict text-xs font-bold text-muted">Kode {{ item.code }}</p>
              <h2 class="text-base font-bold text-ink">{{ item.name }}</h2>
              <p class="mt-1 text-xs text-muted">
                {{ item.category?.name }} | {{ item.transactions_count ?? 0 }} transaksi
              </p>
            </div>
            <span
              v-if="item.category"
              class="inline-block rounded-[7px] border border-ink/25 px-2.5 py-0.5 text-xs font-semibold uppercase"
              :class="item.category.type === 'income' ? 'bg-income-soft text-income' : 'bg-expense-soft text-expense'"
            >
              {{ item.category.type }}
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
      :title="editingItem ? 'Edit COA' : 'Tambah COA'"
      @close="formModalOpen = false"
    >
      <form class="space-y-4" @submit.prevent="saveCoa">
        <div>
          <label for="form-coa-code" class="pos-label">Kode COA (unik, maks. 10 karakter)</label>
          <input
            id="form-coa-code"
            v-model="formCode"
            type="text"
            maxlength="10"
            required
            placeholder="Contoh: 404 atau 606"
            class="pos-input"
          >
          <p v-if="formErrors.code" class="mt-1.5 text-xs font-medium text-expense">
            {{ formErrors.code }}
          </p>
        </div>

        <div>
          <label for="form-coa-name" class="pos-label">Nama COA</label>
          <input
            id="form-coa-name"
            v-model="formName"
            type="text"
            maxlength="150"
            required
            placeholder="Contoh: Bonus Proyek"
            class="pos-input"
          >
          <p v-if="formErrors.name" class="mt-1.5 text-xs font-medium text-expense">
            {{ formErrors.name }}
          </p>
        </div>

        <div>
          <label for="form-coa-cat" class="pos-label">Kategori COA</label>
          <select id="form-coa-cat" v-model="formCategoryId" class="pos-input" required>
            <option value="" disabled>Pilih kategori</option>
            <option v-for="cat in categories" :key="cat.id" :value="cat.id">
              {{ cat.name }} ({{ cat.type }})
            </option>
          </select>
          <p v-if="formErrors.coa_category_id" class="mt-1.5 text-xs font-medium text-expense">
            {{ formErrors.coa_category_id }}
          </p>
        </div>

        <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
          <button type="button" class="pos-btn-outline" @click="formModalOpen = false">
            Batal
          </button>
          <button type="submit" class="pos-btn-primary" :disabled="saving">
            {{ saving ? 'Menyimpan...' : (editingItem ? 'Simpan Perubahan' : 'Simpan COA') }}
          </button>
        </div>
      </form>
    </AppModal>

    <AppModal
      :open="Boolean(deleteTarget)"
      title="Hapus COA"
      @close="deleteTarget = null"
    >
      <p class="text-sm leading-relaxed text-ink">
        Yakin ingin menghapus COA <strong>{{ deleteTarget?.code }} - {{ deleteTarget?.name }}</strong>?
        COA yang masih dipakai oleh transaksi tidak dapat dihapus.
      </p>
      <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        <button type="button" class="pos-btn-outline" @click="deleteTarget = null">
          Batal
        </button>
        <button type="button" class="pos-btn-danger" :disabled="deleting" @click="confirmDelete">
          {{ deleting ? 'Menghapus...' : 'Ya, Hapus COA' }}
        </button>
      </div>
    </AppModal>
  </div>
</template>
