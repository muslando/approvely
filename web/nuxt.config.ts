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
      link: [
        { rel: 'icon', type: 'image/svg+xml', href: '/favicon.svg' },
        // Add to Home Screen: standalone app, no browser chrome.
        { rel: 'manifest', href: '/manifest.webmanifest' },
        { rel: 'apple-touch-icon', href: '/icon-180.png' },
      ],
      meta: [
        { name: 'viewport', content: 'width=device-width, initial-scale=1, viewport-fit=cover' },
        { name: 'theme-color', content: '#ffffff' },
        { name: 'apple-mobile-web-app-capable', content: 'yes' },
        { name: 'mobile-web-app-capable', content: 'yes' },
        { name: 'apple-mobile-web-app-status-bar-style', content: 'default' },
        { name: 'apple-mobile-web-app-title', content: 'Approvely' },
      ],
    },
  },

  colorMode: { preference: 'light' },

  // Onest is self-hosted by @nuxt/fonts (bundled with Nuxt UI): no render-blocking
  // Google Fonts stylesheet on first load. It defaults to weight 400 only, so list
  // every weight the UI uses.
  fonts: {
    families: [{ name: 'Onest', provider: 'google', weights: [400, 500, 600, 700] }],
  },

  // Password for the one-click demo logins, read from web/.env (same value as the
  // API's DEMO_PASSWORD). Empty in production builds so it never reaches the bundle;
  // without it the one-click buttons are hidden.
  vite: {
    define: {
      __DEMO_PASSWORD__: JSON.stringify(
        process.env.NODE_ENV === 'production' ? '' : (process.env.DEMO_PASSWORD ?? ''),
      ),
    },
  },

  // Local brand marks the iconify sets lack (logos:instagram-icon is monochrome): i-brand-<file>.
  // SVG edits are picked up on dev-server restart (the icon server bundle is built at startup).
  icon: {
    customCollections: [{ prefix: 'brand', dir: './app/assets/icons' }],
    // Bundle every icon named in the source (i-hugeicons-…, i-logos-…, i-brand-…) into the
    // client, so navigating never waits on /api/_nuxt_icon/*.json for icons on the next page.
    // .ts is included because channel icons are declared in app/utils/channels.ts.
    clientBundle: {
      scan: { globInclude: ['**/*.{vue,ts}'], globExclude: ['node_modules', 'dist', 'build', 'coverage', 'test', 'tests', '.*'] },
      includeCustomCollections: true,
    },
  },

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
