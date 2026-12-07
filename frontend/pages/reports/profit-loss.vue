<script setup lang="ts">
import type { ProfitLossReport } from '~/types/api'

useHead({
  title: 'Laporan Profit/Loss | LabaRugi',
})

const { request, downloadExcel } = useApi()
const cache = useAppCache()

const currentYear = new Date().getFullYear()
const startMonth = ref(`${currentYear}-01`)
const endMonth = ref(`${currentYear}-12`)
const loading = ref(true)
const exporting = ref(false)
const errorMessage = ref('')
const banner = ref<{ type: 'success' | 'error' | 'info'; message: string } | null>(null)
const report = ref<ProfitLossReport | null>(null)

async function fetchReport() {
  errorMessage.value = ''

  if (startMonth.value && endMonth.value && endMonth.value < startMonth.value) {
    errorMessage.value = 'Periode akhir harus sama dengan atau setelah periode awal.'
    return
  }

  const cacheKey = `report:${startMonth.value}:${endMonth.value}`
  const cached = cache.get<ProfitLossReport>(cacheKey)
  if (cached) {
    report.value = cached
    loading.value = false
  } else {
    loading.value = true
  }

  try {
    const res = await request<{ data: ProfitLossReport }>('/reports/profit-loss', {
      query: {
        start: startMonth.value || undefined,
        end: endMonth.value || undefined,
      },
    })
    report.value = res.data
    startMonth.value = res.data.period.start
    endMonth.value = res.data.period.end
    cache.set(`report:${res.data.period.start}:${res.data.period.end}`, res.data)
  } catch (err) {
    if (!cached) {
      errorMessage.value = extractApiError(err, 'Gagal memuat laporan Profit/Loss.')
    }
  } finally {
    loading.value = false
  }
}

onMounted(fetchReport)

function lastThreeMonthsRange(): { start: string; end: string } {
  const endDate = new Date()
  const startDate = new Date(endDate.getFullYear(), endDate.getMonth() - 2, 1)
  const fmt = (d: Date) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`
  return { start: fmt(startDate), end: fmt(endDate) }
}

function applyCurrentYearPreset() {
  startMonth.value = `${currentYear}-01`
  endMonth.value = `${currentYear}-12`
  fetchReport()
}

function applyLastThreeMonthsPreset() {
  const range = lastThreeMonthsRange()
  startMonth.value = range.start
  endMonth.value = range.end
  fetchReport()
}

function applyCurrentMonthPreset() {
  const ym = currentYearMonth()
  startMonth.value = ym
  endMonth.value = ym
  fetchReport()
}

const isCurrentYearActive = computed(
  () => startMonth.value === `${currentYear}-01` && endMonth.value === `${currentYear}-12`,
)
const isLastThreeMonthsActive = computed(() => {
  const range = lastThreeMonthsRange()
  return startMonth.value === range.start && endMonth.value === range.end
})
const isCurrentMonthActive = computed(() => {
  const ym = currentYearMonth()
  return startMonth.value === ym && endMonth.value === ym
})

async function handleExportExcel() {
  exporting.value = true
  banner.value = null

  try {
    const fallbackName = `profit-loss-${startMonth.value}-to-${endMonth.value}.xlsx`
    await downloadExcel(
      '/reports/profit-loss/export',
      { start: startMonth.value, end: endMonth.value },
      fallbackName,
    )
    banner.value = { type: 'success', message: `Laporan Excel (${fallbackName}) berhasil diunduh.` }
  } catch (err) {
    banner.value = {
      type: 'error',
      message: err instanceof Error ? err.message : 'Gagal mengunduh file Excel.',
    }
  } finally {
    exporting.value = false
  }
}
</script>

<template>
  <div class="space-y-6">
    <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
      <div>
        <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-4xl">
          Laporan <span class="pos-highlight">Profit/Loss</span>
        </h1>
        <p class="mt-2 text-sm text-muted sm:text-base">
          Rekap bulanan pemasukan, pengeluaran, dan laba bersih per kategori COA siap ekspor ke Excel.
        </p>
      </div>

      <button
        type="button"
        class="pos-btn-lime self-start sm:self-auto"
        :disabled="exporting || loading || !report"
        @click="handleExportExcel"
      >
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2" />
        </svg>
        <span>{{ exporting ? 'Mengunduh Excel...' : 'Export Excel (.xlsx)' }}</span>
      </button>
    </section>

    <StatusBanner
      v-if="banner"
      :type="banner.type"
      :message="banner.message"
      @dismiss="banner = null"
    />

    <section class="pos-card-muted p-4 sm:p-5">
      <form class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between" @submit.prevent="fetchReport">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:flex lg:items-end">
          <div>
            <label for="report-start" class="pos-label">Periode Awal (YYYY-MM)</label>
            <input id="report-start" v-model="startMonth" type="month" required class="pos-input lg:w-44">
          </div>

          <div>
            <label for="report-end" class="pos-label">Periode Akhir (YYYY-MM)</label>
            <input id="report-end" v-model="endMonth" type="month" required class="pos-input lg:w-44">
          </div>

          <button type="submit" class="pos-btn-primary sm:col-span-2 lg:col-span-1" :disabled="loading">
            {{ loading ? 'Memuat...' : 'Tampilkan Laporan' }}
          </button>
        </div>

        <div class="flex flex-wrap gap-2">
          <button
            type="button"
            class="pos-btn-outline"
            :class="isCurrentYearActive ? 'bg-limebrand font-semibold shadow-brutal-sm hover:bg-limebrand' : ''"
            @click="applyCurrentYearPreset"
          >
            Tahun {{ currentYear }}
          </button>
          <button
            type="button"
            class="pos-btn-outline"
            :class="isLastThreeMonthsActive ? 'bg-limebrand font-semibold shadow-brutal-sm hover:bg-limebrand' : ''"
            @click="applyLastThreeMonthsPreset"
          >
            3 Bulan Terakhir
          </button>
          <button
            type="button"
            class="pos-btn-outline"
            :class="isCurrentMonthActive ? 'bg-limebrand font-semibold shadow-brutal-sm hover:bg-limebrand' : ''"
            @click="applyCurrentMonthPreset"
          >
            Bulan Ini
          </button>
        </div>
      </form>
    </section>

    <div v-if="errorMessage" class="pos-card p-6">
      <p class="font-semibold text-expense">{{ errorMessage }}</p>
      <button type="button" class="pos-btn-primary mt-4" @click="fetchReport">
        Coba Muat Ulang
      </button>
    </div>

    <div v-else-if="loading" class="pos-card p-8 text-center">
      <p class="font-semibold text-ink">Menyusun laporan Profit/Loss periode {{ startMonth }} s/d {{ endMonth }}...</p>
    </div>

    <template v-else-if="report">
      <section aria-label="Ringkasan total periode" class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="pos-card-lime p-5">
          <p class="text-sm font-semibold text-ink">Total Income ({{ report.period.start }} s/d {{ report.period.end }})</p>
          <p class="tabular-nums-strict mt-2 text-2xl font-bold text-ink">
            {{ formatRupiah(report.income.grand_total) }}
          </p>
        </div>

        <div class="pos-card-muted p-5">
          <p class="text-sm font-semibold text-ink">Total Expense ({{ report.period.start }} s/d {{ report.period.end }})</p>
          <p class="tabular-nums-strict mt-2 text-2xl font-bold text-expense">
            {{ formatRupiah(report.expense.grand_total) }}
          </p>
        </div>

        <div class="pos-card-dark p-5">
          <p class="text-sm font-medium text-[#D6D7E0]">Net Income Periode</p>
          <p
            class="tabular-nums-strict mt-2 text-2xl font-bold"
            :class="report.net_income.grand_total >= 0 ? 'text-limebrand' : 'text-expense-soft'"
          >
            {{ formatRupiah(report.net_income.grand_total) }}
          </p>
        </div>
      </section>

      <section class="pos-card overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full min-w-[640px] border-collapse text-sm">
            <thead>
              <tr class="border-b border-ink bg-ink text-white">
                <th class="sticky left-0 z-20 min-w-[160px] border-r border-white/15 bg-ink px-5 py-4 text-left font-semibold sm:min-w-[190px]">Category</th>
                <th
                  v-for="month in report.months"
                  :key="month"
                  class="tabular-nums-strict whitespace-nowrap px-4 py-4 text-right font-semibold"
                >
                  {{ month }}
                </th>
                <th class="whitespace-nowrap px-5 py-4 text-right font-semibold">Total</th>
              </tr>
            </thead>

            <tbody>
              <tr class="border-b border-ink/20 bg-surface">
                <th
                  scope="colgroup"
                  class="sticky left-0 z-10 border-r border-ink/15 bg-surface px-5 py-2.5 text-left text-xs font-bold uppercase tracking-wider text-income"
                >
                  Income
                </th>
                <td :colspan="report.months.length + 1" class="bg-surface" />
              </tr>

              <tr v-if="report.income.categories.length === 0" class="border-b border-ink/15">
                <td class="sticky left-0 z-10 border-r border-ink/15 bg-white px-5 py-3 text-xs text-muted sm:text-sm">
                  Belum ada kategori Income.
                </td>
                <td :colspan="report.months.length + 1" class="bg-white" />
              </tr>

              <tr
                v-for="cat in report.income.categories"
                :key="'inc-' + cat.id"
                class="border-b border-ink/15 hover:bg-surface/50"
              >
                <td class="sticky left-0 z-10 border-r border-ink/15 bg-white px-5 py-3 font-medium text-ink">{{ cat.name }}</td>
                <td
                  v-for="month in report.months"
                  :key="cat.id + '-' + month"
                  class="tabular-nums-strict whitespace-nowrap px-4 py-3 text-right text-ink"
                >
                  {{ formatRupiah(cat.amounts[month] ?? 0, false) }}
                </td>
                <td class="tabular-nums-strict whitespace-nowrap px-5 py-3 text-right font-semibold text-ink">
                  {{ formatRupiah(cat.total, false) }}
                </td>
              </tr>

              <tr class="border-y border-ink bg-income-soft font-bold text-income">
                <td class="sticky left-0 z-10 border-r border-ink/15 bg-income-soft px-5 py-3.5">Total Income</td>
                <td
                  v-for="month in report.months"
                  :key="'tot-inc-' + month"
                  class="tabular-nums-strict whitespace-nowrap px-4 py-3.5 text-right"
                >
                  {{ formatRupiah(report.income.totals[month] ?? 0, false) }}
                </td>
                <td class="tabular-nums-strict whitespace-nowrap px-5 py-3.5 text-right">
                  {{ formatRupiah(report.income.grand_total, false) }}
                </td>
              </tr>

              <tr class="border-b border-ink/20 bg-surface">
                <th
                  scope="colgroup"
                  class="sticky left-0 z-10 border-r border-ink/15 bg-surface px-5 py-2.5 text-left text-xs font-bold uppercase tracking-wider text-expense"
                >
                  Expense
                </th>
                <td :colspan="report.months.length + 1" class="bg-surface" />
              </tr>

              <tr v-if="report.expense.categories.length === 0" class="border-b border-ink/15">
                <td class="sticky left-0 z-10 border-r border-ink/15 bg-white px-5 py-3 text-xs text-muted sm:text-sm">
                  Belum ada kategori Expense.
                </td>
                <td :colspan="report.months.length + 1" class="bg-white" />
              </tr>

              <tr
                v-for="cat in report.expense.categories"
                :key="'exp-' + cat.id"
                class="border-b border-ink/15 hover:bg-surface/50"
              >
                <td class="sticky left-0 z-10 border-r border-ink/15 bg-white px-5 py-3 font-medium text-ink">{{ cat.name }}</td>
                <td
                  v-for="month in report.months"
                  :key="cat.id + '-' + month"
                  class="tabular-nums-strict whitespace-nowrap px-4 py-3 text-right text-ink"
                >
                  {{ formatRupiah(cat.amounts[month] ?? 0, false) }}
                </td>
                <td class="tabular-nums-strict whitespace-nowrap px-5 py-3 text-right font-semibold text-ink">
                  {{ formatRupiah(cat.total, false) }}
                </td>
              </tr>

              <tr class="border-y border-ink bg-expense-soft font-bold text-expense">
                <td class="sticky left-0 z-10 border-r border-ink/15 bg-expense-soft px-5 py-3.5">Total Expense</td>
                <td
                  v-for="month in report.months"
                  :key="'tot-exp-' + month"
                  class="tabular-nums-strict whitespace-nowrap px-4 py-3.5 text-right"
                >
                  {{ formatRupiah(report.expense.totals[month] ?? 0, false) }}
                </td>
                <td class="tabular-nums-strict whitespace-nowrap px-5 py-3.5 text-right">
                  {{ formatRupiah(report.expense.grand_total, false) }}
                </td>
              </tr>

              <tr class="bg-ink font-bold text-white">
                <td class="sticky left-0 z-10 border-r border-white/15 bg-ink px-5 py-4 text-base">Net Income</td>
                <td
                  v-for="month in report.months"
                  :key="'net-' + month"
                  class="tabular-nums-strict whitespace-nowrap px-4 py-4 text-right text-base"
                  :class="(report.net_income.amounts[month] ?? 0) >= 0 ? 'text-limebrand' : 'text-expense-soft'"
                >
                  {{ formatRupiah(report.net_income.amounts[month] ?? 0, false) }}
                </td>
                <td
                  class="tabular-nums-strict whitespace-nowrap px-5 py-4 text-right text-base"
                  :class="report.net_income.grand_total >= 0 ? 'text-limebrand' : 'text-expense-soft'"
                >
                  {{ formatRupiah(report.net_income.grand_total, false) }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </template>
  </div>
</template>
