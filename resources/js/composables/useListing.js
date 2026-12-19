import axios from 'axios'
import { reactive, ref, onMounted, onBeforeUnmount } from 'vue'

export function useListing(endpoint) {
  const state = reactive({ page: 1, pages: 1, loading: true, error: '' })
  const items = ref([])
  let pending
  async function load(page = 1, background = false) {
    pending?.abort()
    pending = new AbortController()
    const { signal } = pending
    if (!background) state.loading = true
    try {
      const { data } = await axios.get(endpoint(), { params: { page }, signal })
      if (signal.aborted) return
      if (page > data.last_page) return load(data.last_page)
      items.value = data.data
      state.pages = data.last_page
      state.page = data.current_page
      state.error = ''
    } catch {
      if (!signal.aborted && !background) state.error = 'Daftar tidak dapat dimuat.'
    } finally {
      if (!signal.aborted) state.loading = false
    }
  }
  onMounted(() => load())
  onBeforeUnmount(() => pending?.abort())
  return { items, state, load }
}
