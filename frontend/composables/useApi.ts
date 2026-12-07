import type { FetchOptions } from 'ofetch'

export function extractApiError(err: unknown, fallback = 'Terjadi kesalahan saat memproses permintaan.'): string {
  const e = err as {
    data?: { message?: string; errors?: Record<string, string[]> }
    message?: string
  }

  if (e?.data?.errors) {
    const firstKey = Object.keys(e.data.errors)[0]
    if (firstKey && e.data.errors[firstKey]?.[0]) {
      return e.data.errors[firstKey][0]
    }
  }

  if (e?.data?.message) {
    return e.data.message
  }

  return fallback
}

export function extractFieldErrors(err: unknown): Record<string, string> {
  const e = err as { data?: { errors?: Record<string, string[]> } }
  const out: Record<string, string> = {}

  if (!e?.data?.errors) return out

  for (const [key, messages] of Object.entries(e.data.errors)) {
    if (messages[0]) {
      out[key] = messages[0]
    }
  }

  return out
}

export function useApi() {
  const config = useRuntimeConfig()
  const token = useCookie<string | null>('auth_token', { default: () => null })
  const baseURL = config.public.apiBaseUrl as string

  async function request<T>(path: string, options: FetchOptions<'json'> = {}): Promise<T> {
    const headers: Record<string, string> = {
      Accept: 'application/json',
      ...(options.headers as Record<string, string> | undefined),
    }

    if (token.value) {
      headers.Authorization = `Bearer ${token.value}`
    }

    try {
      return await $fetch<T>(path, {
        baseURL,
        ...options,
        headers,
      })
    } catch (err: unknown) {
      const status = (err as { response?: { status?: number }; status?: number })?.response?.status
        ?? (err as { status?: number })?.status

      if (status === 401 && path !== '/login') {
        token.value = null
        await navigateTo('/login')
      }

      throw err
    }
  }

  async function downloadExcel(path: string, query: Record<string, string>, fallbackFilename: string): Promise<void> {
    const url = new URL(`${baseURL}${path}`)
    for (const [k, v] of Object.entries(query)) {
      if (v) url.searchParams.set(k, v)
    }

    const res = await fetch(url.toString(), {
      method: 'GET',
      headers: {
        Accept: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ...(token.value ? { Authorization: `Bearer ${token.value}` } : {}),
      },
    })

    if (res.status === 401) {
      token.value = null
      await navigateTo('/login')
      throw new Error('Sesi berakhir. Silakan login kembali.')
    }

    if (!res.ok) {
      throw new Error('Gagal mengunduh laporan Excel. Periksa filter periode Anda.')
    }

    const disposition = res.headers.get('content-disposition') || ''
    const match = disposition.match(/filename="?([^";]+)"?/i)
    const filename = match?.[1] || fallbackFilename

    const blob = await res.blob()
    const objectUrl = URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = objectUrl
    link.download = filename
    document.body.appendChild(link)
    link.click()
    link.remove()
    URL.revokeObjectURL(objectUrl)
  }

  return {
    request,
    downloadExcel,
  }
}
