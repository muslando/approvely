/** Browser URL of an API path: requests reach Laravel through the Nuxt proxy at /backend (sanctum.baseUrl). */
export function backendUrl(path?: string | null): string | null {
  return path ? `/backend${path}` : null
}
