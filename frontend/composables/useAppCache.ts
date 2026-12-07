export function useAppCache() {
  const store = useState<Record<string, unknown>>('app_api_cache', () => ({}))

  function get<T>(key: string): T | null {
    return (key in store.value ? (store.value[key] as T) : null)
  }

  function set<T>(key: string, value: T): void {
    store.value[key] = value
  }

  function invalidate(prefix?: string): void {
    if (!prefix) {
      store.value = {}
      return
    }
    for (const key of Object.keys(store.value)) {
      if (key.startsWith(prefix)) {
        delete store.value[key]
      }
    }
  }

  return { get, set, invalidate }
}
