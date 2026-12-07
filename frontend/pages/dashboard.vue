<script setup lang="ts">
import type { PaginatedResponse, ProfitLossReport, TransactionItem } from '~/types/api'

useHead({
  title: 'Dashboard | LabaRugi',
})

const { request } = useApi()
const cache = useAppCache()

const selectedMonth = ref(currentYearMonth())
const loading = ref(true)
const errorMessage = ref('')
const report = ref<ProfitLossReport | null>(null)
const latestTransactions = ref<TransactionItem[]>([])
const latestAvailableMonth = ref<string | null>(null)

async function loadDashboard() {
  const cacheKey = `dashboard:${selectedMonth.value}`
  const cached = cache.get<{
    report: ProfitLossReport
    latestTransactions: TransactionItem[]
    latestAvailableMonth: string | null
  }>(cacheKey)

  if (cached) {
    report.value = cached.report
    latestTransactions.value = cached.latestTransactions
    latestAvailableMonth.value = cached.latestAvailableMonth
    loading.value = false
  } else {
    loading.value = true
  }
  errorMessage.value = ''

  try {
    const [reportRes, txRes] = await Promise.all([
      request<{ data: ProfitLossReport }>('/reports/profit-loss', {
        query: {
          start: selectedMonth.value,
          end: selectedMonth.value,
        },
      }),
      request<PaginatedResponse<TransactionItem>>('/transactions', {
        query: { per_page: 5 },
      }),
    ])

    report.value = reportRes.data
    latestTransactions.value = txRes.data
    latestAvailableMonth.value = txRes.data[0]?.transaction_date?.slice(0, 7) ?? null

    cache.set(cacheKey, {
      report: report.value,
      latestTransactions: latestTransactions.value,
      latestAvailableMonth: latestAvailableMonth.value,
    })
  } catch (err) {
    if (!cached) {
      errorMessage.value = extractApiError(err, 'Gagal memuat ringkasan dashboard.')
    }
  } finally {
    loading.value = false
  }
}

watch(selectedMonth, () => {
  loadDashboard()
})

onMounted(() => {
  loadDashboard()
})

const monthIncome = computed(() => report.value?.income.totals[selectedMonth.value] ?? 0)
const monthExpense = computed(() => report.value?.expense.totals[selectedMonth.value] ?? 0)
const monthNet = computed(() => report.value?.net_income.amounts[selectedMonth.value] ?? 0)

const monthHasActivity = computed(() => monthIncome.value !== 0 || monthExpense.value !== 0)

const maxCategoryAmount = computed(() => {
  if (!report.value) return 1
  const all = [
    ...report.value.income.categories.map(c => c.amounts[selectedMonth.value] ?? 0),
    ...report.value.expense.categories.map(c => c.amounts[selectedMonth.value] ?? 0),
  ]
  return Math.max(...all, 1)
})

function barWidth(amount: number): string {
  if (amount <= 0) return '0%'
  return `${Math.max(4, Math.round((amount / maxCategoryAmount.value) * 100))}%`
}

function jumpToLatestMonth() {
  if (latestAvailableMonth.value) {
    selectedMonth.value = latestAvailableMonth.value
  }
}
</script>

<template>
  <div class="space-y-8">
    <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
      <div>
        <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-4xl">
          Ringkasan <span class="pos-highlight">{{ formatMonthLabel(selectedMonth) }}</span>
        </h1>
        <p class="mt-2 text-sm text-muted sm:text-base">
          Pantau total pemasukan, pengeluaran, dan laba bersih per bulan berdasarkan kategori COA.
        </p>
      </div>

      <div class="flex flex-wrap items-end gap-3">
        <div>
          <label for="dashboard-month" class="pos-label">Pilih Bulan</label>
          <input
            id="dashboard-month"
            v-model="selectedMonth"
            type="month"
            class="pos-input w-48"
          >
        </div>
        <NuxtLink to="/reports/profit-loss" class="pos-btn-lime">
          Buka Laporan Lengkap
        </NuxtLink>
      </div>
    </section>

    <StatusBanner
      v-if="errorMessage"
      type="error"
      :message="errorMessage"
      @dismiss="errorMessage = ''"
    />

    <div v-if="errorMessage" class="pos-card-muted p-6">
      <p class="text-sm text-muted">Data ringkasan belum bisa diambil dari server API.</p>
      <button type="button" class="pos-btn-primary mt-4" @click="loadDashboard">
        Muat Ulang Ringkasan
      </button>
    </div>

    <div v-else-if="loading" class="pos-card-muted p-8 text-center">
      <p class="text-base font-semibold text-ink">Memuat ringkasan {{ formatMonthLabel(selectedMonth) }}...</p>
      <p class="mt-1 text-sm text-muted">Menghitung total income, expense, dan transaksi terbaru.</p>
    </div>

    <template v-else-if="report">
      <div
        v-if="!monthHasActivity && latestAvailableMonth && latestAvailableMonth !== selectedMonth"
        class="pos-card-muted flex flex-col items-start justify-between gap-4 p-5 sm:flex-row sm:items-center"
      >
        <div>
          <p class="font-semibold text-ink">
            Belum ada transaksi tercatat pada {{ formatMonthLabel(selectedMonth) }}.
          </p>
          <p class="mt-1 text-sm text-muted">
            Data transaksi terakhir tersedia pada bulan {{ formatMonthLabel(latestAvailableMonth) }}.
          </p>
        </div>
        <div class="flex flex-wrap gap-2">
          <button type="button" class="pos-btn-lime" @click="jumpToLatestMonth">
            Lihat {{ formatMonthLabel(latestAvailableMonth) }}
          </button>
          <NuxtLink to="/transactions" class="pos-btn-outline">
            Catat Transaksi
          </NuxtLink>
        </div>
      </div>

      <section aria-label="Metrik laba rugi bulanan" class="grid grid-cols-1 gap-5 md:grid-cols-12">
        <div class="pos-card-dark p-6 md:col-span-6 lg:col-span-5">
          <p class="text-sm font-medium text-[#D6D7E0]">Net Income ({{ selectedMonth }})</p>
          <p
            class="tabular-nums-strict mt-3 text-3xl font-bold tracking-tight sm:text-4xl"
            :class="monthNet >= 0 ? 'text-limebrand' : 'text-expense-soft'"
          >
            {{ formatRupiah(monthNet) }}
          </p>
          <p class="mt-4 text-sm text-[#D6D7E0]">
            Selisih Total Income dikurangi Total Expense pada bulan {{ formatMonthLabel(selectedMonth) }}.
          </p>
        </div>

        <div class="pos-card-lime p-6 md:col-span-3 lg:col-span-4">
          <p class="text-sm font-semibold text-ink">Total Income</p>
          <p class="tabular-nums-strict mt-3 text-2xl font-bold text-ink sm:text-3xl">
            {{ formatRupiah(monthIncome) }}
          </p>
          <p class="mt-4 text-sm text-ink/80">
            {{ report.income.categories.length }} kategori pemasukan.
          </p>
        </div>

        <div class="pos-card-muted p-6 md:col-span-3">
          <p class="text-sm font-semibold text-ink">Total Expense</p>
          <p class="tabular-nums-strict mt-3 text-2xl font-bold text-expense sm:text-3xl">
            {{ formatRupiah(monthExpense) }}
          </p>
          <p class="mt-4 text-sm text-muted">
            {{ report.expense.categories.length }} kategori pengeluaran.
          </p>
        </div>
      </section>

      <section class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <div class="pos-card p-6 lg:col-span-6">
          <div class="flex items-center justify-between gap-3">
            <h2 class="text-lg font-bold text-ink">
              <span class="pos-highlight">Komposisi per Kategori</span>
            </h2>
            <span class="text-xs font-medium text-muted">{{ selectedMonth }}</span>
          </div>

          <div class="mt-6 space-y-5">
            <div>
              <h3 class="text-sm font-semibold text-income">Income</h3>
              <ul class="mt-2.5 space-y-3">
                <li
                  v-for="cat in report.income.categories"
                  :key="cat.id"
                  class="space-y-1.5"
                >
                  <div class="flex items-center justify-between gap-2 text-sm">
                    <span class="font-medium text-ink">{{ cat.name }}</span>
                    <span class="tabular-nums-strict font-semibold text-ink">
                      {{ formatRupiah(cat.amounts[selectedMonth] ?? 0) }}
                    </span>
                  </div>
                  <div class="h-2.5 w-full overflow-hidden rounded-full border border-ink/20 bg-surface">
                    <div
                      class="h-full bg-limebrand"
                      :style="{ width: barWidth(cat.amounts[selectedMonth] ?? 0) }"
                    />
                  </div>
                </li>
              </ul>
            </div>

            <div class="border-t border-ink/15 pt-5">
              <h3 class="text-sm font-semibold text-expense">Expense</h3>
              <ul class="mt-2.5 space-y-3">
                <li
                  v-for="cat in report.expense.categories"
                  :key="cat.id"
                  class="space-y-1.5"
                >
                  <div class="flex items-center justify-between gap-2 text-sm">
                    <span class="font-medium text-ink">{{ cat.name }}</span>
                    <span class="tabular-nums-strict font-semibold text-ink">
                      {{ formatRupiah(cat.amounts[selectedMonth] ?? 0) }}
                    </span>
                  </div>
                  <div class="h-2.5 w-full overflow-hidden rounded-full border border-ink/20 bg-surface">
                    <div
                      class="h-full bg-ink"
                      :style="{ width: barWidth(cat.amounts[selectedMonth] ?? 0) }"
                    />
                  </div>
                </li>
              </ul>
            </div>
          </div>
        </div>

        <div class="pos-card p-6 lg:col-span-6">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-bold text-ink">Transaksi Terbaru</h2>
            <NuxtLink to="/transactions" class="pos-btn-outline">
              Kelola Transaksi
            </NuxtLink>
          </div>

          <div v-if="latestTransactions.length === 0" class="mt-6 rounded-[16px] border border-dashed border-ink/40 bg-surface p-6 text-center">
            <p class="font-semibold text-ink">Belum ada transaksi tercatat.</p>
            <p class="mt-1 text-sm text-muted">Tambahkan transaksi pertama agar laporan Profit/Loss terisi.</p>
            <NuxtLink to="/transactions" class="pos-btn-primary mt-4">
              Tambah Transaksi
            </NuxtLink>
          </div>

          <ul v-else class="mt-5 divide-y divide-ink/15">
            <li
              v-for="tx in latestTransactions"
              :key="tx.id"
              class="flex flex-col justify-between gap-2 py-3.5 sm:flex-row sm:items-center"
            >
              <div class="min-w-0">
                <p class="truncate font-semibold text-ink">{{ tx.description }}</p>
                <p class="mt-0.5 text-xs text-muted">
                  {{ formatShortDate(tx.transaction_date) }} | {{ tx.coa?.code }} {{ tx.coa?.name }}
                </p>
              </div>
              <div class="shrink-0 text-left sm:text-right">
                <span
                  v-if="tx.credit > 0"
                  class="tabular-nums-strict inline-block rounded-[7px] border border-ink/20 bg-income-soft px-2.5 py-1 text-xs font-semibold text-income"
                >
                  Credit {{ formatRupiah(tx.credit) }}
                </span>
                <span
                  v-else
                  class="tabular-nums-strict inline-block rounded-[7px] border border-ink/20 bg-expense-soft px-2.5 py-1 text-xs font-semibold text-expense"
                >
                  Debit {{ formatRupiah(tx.debit) }}
                </span>
              </div>
            </li>
          </ul>
        </div>
      </section>
    </template>
  </div>
</template>
