export default defineNuxtRouteMiddleware(async (to) => {
  const { token, user, fetchMe } = useAuth()
  const isGuestPage = to.path === '/login' || to.path === '/register'

  if (isGuestPage) {
    if (token.value) {
      if (!user.value) await fetchMe()
      if (token.value) return navigateTo('/dashboard')
    }
    return
  }

  if (!token.value) {
    return navigateTo('/login')
  }

  if (!user.value) {
    const me = await fetchMe()
    if (!me) return navigateTo('/login')
  }
})
