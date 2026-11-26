// https://nuxt.com/docs/api/configuration/nuxt-config
//
// The browser only ever talks to this Nuxt origin. Laravel is reached through the
// sanctum server proxy mounted at /backend/** (Nitro), so the session cookie stays
// first-party + httpOnly and there is no CORS / third-party cookie problem.
const apiBase = process.env.NUXT_API_BASE ?? 'http://127.0.0.1:8000'

export default defineNuxtConfig({
  compatibilityDate: '2025-07-15',
  devtools: { enabled: false },

  modules: ['@nuxt/ui', 'nuxt-auth-sanctum'],

  css: ['~/assets/css/main.css'],

  app: {
    head: {
      htmlAttrs: { lang: 'tr' },
      title: 'Approvely',
      link: [{ rel: 'icon', type: 'image/svg+xml', href: '/favicon.svg' }],
      meta: [{ name: 'theme-color', content: '#f5f5f4' }],
    },
  },

  colorMode: { preference: 'light' },

  sanctum: {
    baseUrl: '/backend',
    mode: 'cookie',
    endpoints: {
      csrf: '/sanctum/csrf-cookie',
      login: '/api/login',
      logout: '/api/logout',
      user: '/api/me',
    },
    redirect: {
      onLogin: '/',
      onLogout: '/login',
      onAuthOnly: '/login',
      onGuestOnly: '/',
    },
    globalMiddleware: { enabled: true },
    serverProxy: {
      enabled: true,
      route: '/backend',
      baseUrl: apiBase,
    },
  },
})
