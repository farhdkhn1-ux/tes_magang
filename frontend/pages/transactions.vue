<script setup lang="ts">
import type { Coa, PaginatedResponse, PaginationMeta, TransactionItem } from '~/types/api'

useHead({
  title: 'Transaksi | LabaRugi',
})

const { request } = useApi()
const cache = useAppCache()

const transactions = ref<TransactionItem[]>([])
const meta = ref<PaginationMeta | null>(null)
const coas = ref<Coa[]>([])
const loading = ref(true)
const errorMessage = ref('')
const banner = ref<{ type: 'success' | 'error' | 'info'; message: string } | null>(null)

const startDate = ref('')
const endDate = ref('')
const coaFilter = ref('')
const search = ref('')
const page = ref(1)

const formModalOpen = ref(false)
const editingItem = ref<TransactionItem | null>(null)
const formDate = ref('')
const formCoaId = ref<number | ''>('')
const formDescription = ref('')
const formAmount = ref<number | ''>('')
const formErrors = ref<Record<string, string>>({})
const saving = ref(false)

const deleteTarget = ref<TransactionItem | null>(null)
const deleting = ref(false)

const incomeCoas = computed(() => coas.value.filter(c => c.category?.type === 'income'))
const expenseCoas = computed(() => coas.value.filter(c => c.category?.type === 'expense'))

const selectedFormCoa = computed(() => coas.value.find(c => c.id === Number(formCoaId.value)) ?? null)

const hasActiveFilters = computed(() => Boolean(startDate.value || endDate.value || coaFilter.value || search.value.trim()))

async function fetchCoas() {
  const cached = cache.get<Coa[]>('coas:all')
  if (cached) {
    coas.value = cached
    return
  }
  const res = await request<{ data: Coa[] }>('/coas')
  coas.value = res.data
  cache.set('coas:all', res.data)
}

async function fetchTransactions() {
  const isDefault = !hasActiveFilters.value && page.value === 1
  const cached = isDefault ? cache.get<PaginatedResponse<TransactionItem>>('transactions:p1') : null
  if (cached) {
    transactions.value = cached.data
    meta.value = cached.meta
    loading.value = false
  } else {
    loading.value = true
  }
  errorMessage.value = ''

  try {
    const res = await request<PaginatedResponse<TransactionItem>>('/transactions', {
      query: {
        start_date: startDate.value || undefined,
        end_date: endDate.value || undefined,
        coa_id: coaFilter.value || undefined,
        search: search.value.trim() || undefined,
        page: page.value,
        per_page: 15,
      },
    })
    transactions.value = res.data
    meta.value = res.meta
    if (isDefault) cache.set('transactions:p1', res)
  } catch (err) {
    if (!cached) {
      errorMessage.value = extractApiError(err, 'Gagal memuat daftar transaksi.')
    }
  } finally {
    loading.value = false
  }
}

onMounted(async () => {
  try {
    await Promise.all([fetchCoas(), fetchTransactions()])
  } catch (err) {
    errorMessage.value = extractApiError(err, 'Gagal memuat data transaksi.')
    loading.value = false
  }
})

let filterTimer: ReturnType<typeof setTimeout> | null = null
watch([startDate, endDate, coaFilter, search], () => {
  page.value = 1
  if (filterTimer) clearTimeout(filterTimer)
  filterTimer = setTimeout(fetchTransactions, 200)
})

function goToPage(target: number) {
  if (!meta.value || target < 1 || target > meta.value.last_page) return
  page.value = target
  fetchTransactions()
}

function resetFilters() {
  startDate.value = ''
  endDate.value = ''
  coaFilter.value = ''
  search.value = ''
  page.value = 1
}

function todayIso(): string {
  return new Date().toISOString().slice(0, 10)
}

function isIncomeTx(tx: TransactionItem): boolean {
  if (tx.coa?.category?.type) {
    return tx.coa.category.type === 'income'
  }
  return tx.credit > 0
}

function txAmount(tx: TransactionItem): number {
  return isIncomeTx(tx) ? (Number(tx.credit) || Number(tx.debit)) : (Number(tx.debit) || Number(tx.credit))
}

function openCreate() {
  editingItem.value = null
  formDate.value = todayIso()
  formCoaId.value = coas.value[0]?.id ?? ''
  formDescription.value = ''
  formAmount.value = ''
  formErrors.value = {}
  formModalOpen.value = true
}

function openEdit(item: TransactionItem) {
  editingItem.value = item
  formDate.value = item.transaction_date
  formCoaId.value = item.coa_id
  formDescription.value = item.description
  formAmount.value = txAmount(item)
  formErrors.value = {}
  formModalOpen.value = true
}

async function saveTransaction() {
  saving.value = true
  formErrors.value = {}

  const amount = Number(formAmount.value || 0)
  if (amount <= 0) {
    formErrors.value = { amount: 'Nominal transaksi harus lebih dari 0.' }
    saving.value = false
    return
  }

  // Map single UI amount to backend debit/credit columns based on COA category type.
  const isIncome = selectedFormCoa.value?.category?.type === 'income'
  const payload = {
    transaction_date: formDate.value,
    coa_id: Number(formCoaId.value),
    description: formDescription.value.trim(),
    debit: isIncome ? 0 : amount,
    credit: isIncome ? amount : 0,
  }

  try {
    if (editingItem.value) {
      await request(`/transactions/${editingItem.value.id}`, {
        method: 'PUT',
        body: payload,
      })
      banner.value = { type: 'success', message: 'Transaksi berhasil diperbarui.' }
    } else {
      await request('/transactions', {
        method: 'POST',
        body: payload,
      })
      banner.value = { type: 'success', message: 'Transaksi baru berhasil dicatat.' }
    }

    formModalOpen.value = false
    cache.invalidate('transactions:')
    cache.invalidate('dashboard:')
    cache.invalidate('report:')
    cache.invalidate('coas:')
    await fetchTransactions()
  } catch (err) {
    formErrors.value = extractFieldErrors(err)
    if (Object.keys(formErrors.value).length === 0) {
      banner.value = { type: 'error', message: extractApiError(err, 'Gagal menyimpan transaksi.') }
    }
  } finally {
    saving.value = false
  }
}

async function confirmDelete() {
  if (!deleteTarget.value) return
  deleting.value = true

  try {
    const res = await request<{ message: string }>(`/transactions/${deleteTarget.value.id}`, {
      method: 'DELETE',
    })
    banner.value = { type: 'success', message: res.message || 'Transaksi berhasil dihapus.' }
    deleteTarget.value = null
    cache.invalidate('transactions:')
    cache.invalidate('dashboard:')
    cache.invalidate('report:')
    cache.invalidate('coas:')
    await fetchTransactions()
  } catch (err) {
    banner.value = { type: 'error', message: extractApiError(err, 'Gagal menghapus transaksi.') }
    deleteTarget.value = null
  } finally {
    deleting.value = false
  }
}
</script>

<template>
  <div class="space-y-6">
    <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
      <div>
        <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-4xl">
          <span class="pos-highlight">Transaksi</span>
        </h1>
        <p class="mt-2 text-sm text-muted sm:text-base">
          Catat transaksi pemasukan (Income) dan pengeluaran (Expense) sesuai akun COA masing-masing.
        </p>
      </div>

      <button type="button" class="pos-btn-lime self-start sm:self-auto" @click="openCreate">
        + Catat Transaksi
      </button>
    </section>

    <StatusBanner
      v-if="banner"
      :type="banner.type"
      :message="banner.message"
      @dismiss="banner = null"
    />

    <section class="pos-card-muted p-4 sm:p-5">
      <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12">
        <div class="lg:col-span-3">
          <label for="tx-start-date" class="pos-label">Dari Tanggal</label>
          <input id="tx-start-date" v-model="startDate" type="date" class="pos-input">
        </div>

        <div class="lg:col-span-3">
          <label for="tx-end-date" class="pos-label">Sampai Tanggal</label>
          <input id="tx-end-date" v-model="endDate" type="date" class="pos-input">
        </div>

        <div class="lg:col-span-3">
          <label for="tx-coa-filter" class="pos-label">Filter COA</label>
          <select id="tx-coa-filter" v-model="coaFilter" class="pos-input">
            <option value="">Semua COA</option>
            <optgroup label="Income">
              <option v-for="coa in incomeCoas" :key="coa.id" :value="String(coa.id)">
                {{ coa.code }} - {{ coa.name }}
              </option>
            </optgroup>
            <optgroup label="Expense">
              <option v-for="coa in expenseCoas" :key="coa.id" :value="String(coa.id)">
                {{ coa.code }} - {{ coa.name }}
              </option>
            </optgroup>
          </select>
        </div>

        <div class="lg:col-span-3">
          <label for="tx-search" class="pos-label">Cari Deskripsi / COA</label>
          <input
            id="tx-search"
            v-model="search"
            type="search"
            placeholder="Ketik deskripsi..."
            class="pos-input"
          >
        </div>
      </div>

      <div v-if="hasActiveFilters" class="mt-3 flex justify-end">
        <button type="button" class="pos-btn-outline" @click="resetFilters">
          Reset Semua Filter
        </button>
      </div>
    </section>

    <div v-if="errorMessage" class="pos-card p-6">
      <p class="font-semibold text-expense">{{ errorMessage }}</p>
      <button type="button" class="pos-btn-primary mt-4" @click="fetchTransactions">
        Coba Muat Ulang
      </button>
    </div>

    <div v-else-if="loading" class="pos-card p-8 text-center">
      <p class="font-semibold text-ink">Memuat daftar transaksi...</p>
    </div>

    <div v-else-if="transactions.length === 0" class="pos-card p-8 text-center">
      <p class="text-base font-semibold text-ink">
        {{ hasActiveFilters ? 'Tidak ada transaksi pada rentang atau filter tersebut.' : 'Belum ada transaksi tercatat.' }}
      </p>
      <p class="mt-1 text-sm text-muted">
        {{ hasActiveFilters ? 'Perluas rentang tanggal atau reset filter untuk melihat transaksi lain.' : 'Tambahkan transaksi pertama untuk mulai menghitung laporan Profit/Loss.' }}
      </p>
      <div class="mt-4 flex justify-center gap-3">
        <button v-if="hasActiveFilters" type="button" class="pos-btn-outline" @click="resetFilters">
          Reset Filter
        </button>
        <button type="button" class="pos-btn-primary" @click="openCreate">
          Catat Transaksi
        </button>
      </div>
    </div>

    <template v-else>
      <div class="pos-card hidden overflow-x-auto lg:block">
        <table class="w-full border-collapse text-left text-sm">
          <thead>
            <tr class="border-b border-ink bg-ink text-white">
              <th class="px-4 py-3.5 font-semibold">Tanggal</th>
              <th class="px-4 py-3.5 font-semibold">COA & Kategori</th>
              <th class="px-4 py-3.5 font-semibold">Deskripsi</th>
              <th class="px-4 py-3.5 text-right font-semibold">Debit</th>
              <th class="px-4 py-3.5 text-right font-semibold">Credit</th>
              <th class="px-4 py-3.5 text-right font-semibold">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-ink/15">
            <tr v-for="tx in transactions" :key="tx.id" class="hover:bg-surface/70">
              <td class="tabular-nums-strict whitespace-nowrap px-4 py-3.5 font-medium text-ink">
                {{ tx.transaction_date }}
              </td>
              <td class="px-4 py-3.5">
                <p class="font-semibold text-ink">{{ tx.coa?.code }} {{ tx.coa?.name }}</p>
                <p class="text-xs text-muted">{{ tx.coa?.category?.name }}</p>
              </td>
              <td class="px-4 py-3.5 text-ink">{{ tx.description }}</td>
              <td
                class="tabular-nums-strict whitespace-nowrap px-4 py-3.5 text-right font-semibold"
                :class="tx.debit > 0 ? 'text-expense' : 'text-muted'"
              >
                {{ formatRupiah(tx.debit) }}
              </td>
              <td
                class="tabular-nums-strict whitespace-nowrap px-4 py-3.5 text-right font-semibold"
                :class="tx.credit > 0 ? 'text-income' : 'text-muted'"
              >
                {{ formatRupiah(tx.credit) }}
              </td>
              <td class="px-4 py-3.5">
                <div class="flex justify-end gap-2">
                  <button type="button" class="pos-btn-outline" @click="openEdit(tx)">
                    Edit
                  </button>
                  <button type="button" class="pos-btn-danger" @click="deleteTarget = tx">
                    Hapus
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="space-y-3 lg:hidden">
        <article v-for="tx in transactions" :key="tx.id" class="pos-card p-4">
          <div class="flex items-start justify-between gap-3">
            <div>
              <p class="tabular-nums-strict text-xs font-semibold text-muted">{{ tx.transaction_date }}</p>
              <h2 class="mt-0.5 text-base font-bold text-ink">{{ tx.description }}</h2>
              <p class="mt-0.5 text-xs text-muted">
                {{ tx.coa?.code }} {{ tx.coa?.name }} ({{ tx.coa?.category?.name }})
              </p>
            </div>
            <span
              class="tabular-nums-strict shrink-0 rounded-[7px] border border-ink/20 px-2.5 py-1 text-xs font-semibold"
              :class="tx.credit > 0 ? 'bg-income-soft text-income' : 'bg-expense-soft text-expense'"
            >
              {{ tx.credit > 0 ? `Credit ${formatRupiah(tx.credit)}` : `Debit ${formatRupiah(tx.debit)}` }}
            </span>
          </div>
          <div class="mt-4 flex gap-2">
            <button type="button" class="pos-btn-outline flex-1" @click="openEdit(tx)">
              Edit
            </button>
            <button type="button" class="pos-btn-danger flex-1" @click="deleteTarget = tx">
              Hapus
            </button>
          </div>
        </article>
      </div>

      <nav
        v-if="meta && meta.last_page > 1"
        aria-label="Navigasi halaman transaksi"
        class="flex flex-col items-center justify-between gap-3 sm:flex-row"
      >
        <p class="text-sm text-muted">
          Menampilkan {{ meta.from ?? 0 }} sampai {{ meta.to ?? 0 }} dari {{ meta.total }} transaksi.
        </p>
        <div class="flex items-center gap-2">
          <button
            type="button"
            class="pos-btn-outline"
            :disabled="meta.current_page <= 1"
            @click="goToPage(meta.current_page - 1)"
          >
            Sebelumnya
          </button>
          <span class="tabular-nums-strict px-3 text-sm font-semibold text-ink">
            {{ meta.current_page }} / {{ meta.last_page }}
          </span>
          <button
            type="button"
            class="pos-btn-outline"
            :disabled="meta.current_page >= meta.last_page"
            @click="goToPage(meta.current_page + 1)"
          >
            Berikutnya
          </button>
        </div>
      </nav>
    </template>

    <AppModal
      :open="formModalOpen"
      :title="editingItem ? 'Edit Transaksi' : 'Catat Transaksi'"
      subtitle="Nominal otomatis masuk ke kolom Credit (Income) atau Debit (Expense) sesuai COA yang dipilih."
      @close="formModalOpen = false"
    >
      <form class="space-y-4" @submit.prevent="saveTransaction">
        <div>
          <label for="form-tx-date" class="pos-label">Tanggal Transaksi</label>
          <input id="form-tx-date" v-model="formDate" type="date" required class="pos-input">
          <p v-if="formErrors.transaction_date" class="mt-1.5 text-xs font-medium text-expense">
            {{ formErrors.transaction_date }}
          </p>
        </div>

        <div>
          <label for="form-tx-coa" class="pos-label">Chart of Account (COA)</label>
          <select id="form-tx-coa" v-model="formCoaId" class="pos-input" required>
            <option value="" disabled>Pilih akun COA</option>
            <optgroup label="Income (Pemasukan)">
              <option v-for="coa in incomeCoas" :key="coa.id" :value="coa.id">
                {{ coa.code }} - {{ coa.name }} ({{ coa.category?.name }})
              </option>
            </optgroup>
            <optgroup label="Expense (Pengeluaran)">
              <option v-for="coa in expenseCoas" :key="coa.id" :value="coa.id">
                {{ coa.code }} - {{ coa.name }} ({{ coa.category?.name }})
              </option>
            </optgroup>
          </select>
          <p v-if="selectedFormCoa?.category" class="mt-1.5 text-xs text-muted">
            Otomatis masuk ke kolom
            <strong :class="selectedFormCoa.category.type === 'income' ? 'text-income' : 'text-expense'">
              {{ selectedFormCoa.category.type === 'income' ? 'Credit (Income)' : 'Debit (Expense)' }}
            </strong>
            (kolom {{ selectedFormCoa.category.type === 'income' ? 'Debit' : 'Credit' }} otomatis Rp 0).
          </p>
          <p v-if="formErrors.coa_id" class="mt-1.5 text-xs font-medium text-expense">
            {{ formErrors.coa_id }}
          </p>
        </div>

        <div>
          <label for="form-tx-desc" class="pos-label">Deskripsi</label>
          <input
            id="form-tx-desc"
            v-model="formDescription"
            type="text"
            maxlength="255"
            required
            placeholder="Contoh: Pembayaran SPP atau Gaji Bulanan"
            class="pos-input"
          >
          <p v-if="formErrors.description" class="mt-1.5 text-xs font-medium text-expense">
            {{ formErrors.description }}
          </p>
        </div>

        <div>
          <label for="form-tx-amount" class="pos-label">Nominal (Rp)</label>
          <input
            id="form-tx-amount"
            v-model.number="formAmount"
            type="number"
            min="1"
            step="any"
            required
            placeholder="Contoh: 500000"
            class="pos-input tabular-nums-strict"
          >
          <p v-if="formErrors.amount || formErrors.debit || formErrors.credit" class="mt-1.5 text-xs font-medium text-expense">
            {{ formErrors.amount || formErrors.debit || formErrors.credit }}
          </p>

          <div
            v-if="selectedFormCoa?.category"
            class="mt-3 grid grid-cols-2 gap-2 rounded-[12px] border border-ink/20 bg-surface p-3 text-xs"
          >
            <div>
              <span class="block text-muted">Debit (Expense)</span>
              <span class="tabular-nums-strict font-bold" :class="selectedFormCoa.category.type === 'expense' ? 'text-expense' : 'text-muted'">
                {{ formatRupiah(selectedFormCoa.category.type === 'expense' ? Number(formAmount || 0) : 0) }}
              </span>
            </div>
            <div>
              <span class="block text-muted">Credit (Income)</span>
              <span class="tabular-nums-strict font-bold" :class="selectedFormCoa.category.type === 'income' ? 'text-income' : 'text-muted'">
                {{ formatRupiah(selectedFormCoa.category.type === 'income' ? Number(formAmount || 0) : 0) }}
              </span>
            </div>
          </div>
        </div>

        <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
          <button type="button" class="pos-btn-outline" @click="formModalOpen = false">
            Batal
          </button>
          <button type="submit" class="pos-btn-primary" :disabled="saving">
            {{ saving ? 'Menyimpan...' : (editingItem ? 'Simpan Perubahan' : 'Simpan Transaksi') }}
          </button>
        </div>
      </form>
    </AppModal>

    <AppModal
      :open="Boolean(deleteTarget)"
      title="Hapus Transaksi"
      @close="deleteTarget = null"
    >
      <p class="text-sm leading-relaxed text-ink">
        Yakin ingin menghapus transaksi <strong>{{ deleteTarget?.description }}</strong>
        pada tanggal {{ deleteTarget?.transaction_date }}?
      </p>
      <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        <button type="button" class="pos-btn-outline" @click="deleteTarget = null">
          Batal
        </button>
        <button type="button" class="pos-btn-danger" :disabled="deleting" @click="confirmDelete">
          {{ deleting ? 'Menghapus...' : 'Ya, Hapus Transaksi' }}
        </button>
      </div>
    </AppModal>
  </div>
</template>
