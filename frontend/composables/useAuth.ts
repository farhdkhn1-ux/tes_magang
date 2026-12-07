import type { AuthUser } from '~/types/api'

export function useAuth() {
  const token = useCookie<string | null>('auth_token', {
    default: () => null,
    sameSite: 'lax',
  })
  const user = useState<AuthUser | null>('auth_user', () => null)
  const { request } = useApi()

  async function register(
    name: string,
    email: string,
    password: string,
    passwordConfirmation: string,
  ): Promise<void> {
    const res = await request<{
      message: string
      data: { token: string; user: AuthUser }
    }>('/register', {
      method: 'POST',
      body: {
        name,
        email,
        password,
        password_confirmation: passwordConfirmation,
      },
    })

    const cache = useAppCache()
    cache.invalidate()
    token.value = res.data.token
    user.value = res.data.user
  }

  async function login(email: string, password: string): Promise<void> {
    const res = await request<{
      message: string
      data: { token: string; user: AuthUser }
    }>('/login', {
      method: 'POST',
      body: { email, password },
    })

    const cache = useAppCache()
    cache.invalidate()
    token.value = res.data.token
    user.value = res.data.user
  }

  async function fetchMe(): Promise<AuthUser | null> {
    if (!token.value) {
      user.value = null
      return null
    }

    try {
      const res = await request<{ data: AuthUser }>('/me')
      user.value = res.data
      return res.data
    } catch {
      token.value = null
      user.value = null
      return null
    }
  }

  async function logout(): Promise<void> {
    const cache = useAppCache()
    try {
      if (token.value) {
        await request('/logout', { method: 'POST' })
      }
    } finally {
      cache.invalidate()
      token.value = null
      user.value = null
      await navigateTo('/login')
    }
  }

  return {
    token,
    user,
    register,
    login,
    fetchMe,
    logout,
  }
}
