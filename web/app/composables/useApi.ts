import type { FetchError } from 'ofetch'

export interface ApiErrorBody {
  message?: string
  code?: string
  errors?: Record<string, string[]>
}

/**
 * All API calls go through here: the Sanctum client (cookie + CSRF + SSR header
 * forwarding via the /backend proxy) plus uniform error handling.
 *  - 401 → session gone, back to /login
 *  - 403/404/422/429/503 → toast with the server's message, error is rethrown
 */
export function useApi() {
  const client = useSanctumClient()
  const toast = useToast()

  // eslint-disable-next-line @typescript-eslint/no-explicit-any
  async function request<T>(url: string, options: Record<string, any> = {}): Promise<T> {
    try {
      // eslint-disable-next-line @typescript-eslint/no-explicit-any
      return await (client as any)(url, options) as T
    }
    catch (error) {
      const err = error as FetchError<ApiErrorBody>
      const status = err.response?.status

      if (status === 401) {
        useSanctumUser().value = null
        await navigateTo('/login')
      }
      else if (import.meta.client && status && status !== 422) {
        toast.add({ title: err.data?.message || 'Beklenmeyen bir hata oluştu.', color: 'error' })
      }
      else if (import.meta.client && status === 422 && err.data?.code) {
        // Domain rule violations (invalid_transition, content_locked, …) — field errors are shown by forms.
        toast.add({ title: err.data.message ?? 'İşlem yapılamadı.', color: 'warning' })
      }
      throw error
    }
  }

  return { request }
}

export function apiErrorMessage(error: unknown, fallback = 'İşlem yapılamadı.'): string {
  const data = (error as FetchError<ApiErrorBody>)?.data
  const firstField = data?.errors ? Object.values(data.errors)[0]?.[0] : undefined
  return firstField ?? data?.message ?? fallback
}
