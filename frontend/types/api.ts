export interface AuthUser {
  id: number
  name: string
  email: string
}

export type CategoryType = 'income' | 'expense'

export interface CoaCategory {
  id: number
  name: string
  type: CategoryType
  coas_count?: number
  created_at?: string
  updated_at?: string
}

export interface Coa {
  id: number
  code: string
  name: string
  coa_category_id: number
  category?: CoaCategory
  transactions_count?: number
  created_at?: string
  updated_at?: string
}

export interface TransactionItem {
  id: number
  transaction_date: string
  coa_id: number
  coa?: Coa
  description: string
  debit: number
  credit: number
  created_at?: string
  updated_at?: string
}

export interface PaginationMeta {
  current_page: number
  last_page: number
  per_page: number
  total: number
  from: number | null
  to: number | null
}

export interface PaginatedResponse<T> {
  data: T[]
  meta: PaginationMeta
}

export interface ProfitLossCategoryRow {
  id: number
  name: string
  type: CategoryType
  amounts: Record<string, number>
  total: number
}

export interface ProfitLossReport {
  period: {
    start: string
    end: string
  }
  months: string[]
  income: {
    categories: ProfitLossCategoryRow[]
    totals: Record<string, number>
    grand_total: number
  }
  expense: {
    categories: ProfitLossCategoryRow[]
    totals: Record<string, number>
    grand_total: number
  }
  net_income: {
    amounts: Record<string, number>
    grand_total: number
  }
}
