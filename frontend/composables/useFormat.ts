const idrFormatter = new Intl.NumberFormat('id-ID', {
  minimumFractionDigits: 0,
  maximumFractionDigits: 0,
})

const monthNames = [
  'Januari',
  'Februari',
  'Maret',
  'April',
  'Mei',
  'Juni',
  'Juli',
  'Agustus',
  'September',
  'Oktober',
  'November',
  'Desember',
]

export function formatRupiah(value: number | string | null | undefined, withPrefix = true): string {
  const num = Number(value ?? 0)
  const sign = num < 0 ? '-' : ''
  const formatted = idrFormatter.format(Math.abs(num))
  return withPrefix ? `${sign}Rp ${formatted}` : `${sign}${formatted}`
}

export function formatMonthLabel(yearMonth: string): string {
  const [year, month] = yearMonth.split('-')
  const idx = Number(month) - 1
  if (!year || idx < 0 || idx > 11) return yearMonth
  return `${monthNames[idx]} ${year}`
}

export function formatShortDate(isoDate: string): string {
  const [year, month, day] = isoDate.split('-')
  const idx = Number(month) - 1
  if (!year || !day || idx < 0 || idx > 11) return isoDate
  return `${Number(day)} ${monthNames[idx].slice(0, 3)} ${year}`
}

export function currentYearMonth(): string {
  const now = new Date()
  const y = now.getFullYear()
  const m = String(now.getMonth() + 1).padStart(2, '0')
  return `${y}-${m}`
}
