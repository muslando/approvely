// Monochrome UI: neutral = stone, primary buttons are ink-black (color="neutral").
// `brand` (orange) is the single accent and only marks "needs action".
export default defineAppConfig({
  ui: {
    colors: {
      primary: 'brand',
      neutral: 'stone',
    },
    icons: {
      arrowDown: 'i-hugeicons-arrow-down-01',
      arrowLeft: 'i-hugeicons-arrow-left-02',
      arrowRight: 'i-hugeicons-arrow-right-02',
      arrowUp: 'i-hugeicons-arrow-up-01',
      caution: 'i-hugeicons-alert-circle',
      check: 'i-hugeicons-tick-02',
      chevronDoubleLeft: 'i-hugeicons-arrow-left-double',
      chevronDoubleRight: 'i-hugeicons-arrow-right-double',
      chevronDown: 'i-hugeicons-arrow-down-01',
      chevronLeft: 'i-hugeicons-arrow-left-01',
      chevronRight: 'i-hugeicons-arrow-right-01',
      chevronUp: 'i-hugeicons-arrow-up-01',
      close: 'i-hugeicons-cancel-01',
      copy: 'i-hugeicons-copy-01',
      copyCheck: 'i-hugeicons-copy-check',
      ellipsis: 'i-hugeicons-more-horizontal',
      error: 'i-hugeicons-cancel-circle',
      external: 'i-hugeicons-arrow-up-right-01',
      eye: 'i-hugeicons-view',
      eyeOff: 'i-hugeicons-view-off',
      info: 'i-hugeicons-information-circle',
      loading: 'i-hugeicons-loading-03',
      menu: 'i-hugeicons-menu-01',
      minus: 'i-hugeicons-minus-sign',
      panelClose: 'i-hugeicons-sidebar-left-01',
      panelOpen: 'i-hugeicons-sidebar-left',
      plus: 'i-hugeicons-add-01',
      reload: 'i-hugeicons-reload',
      search: 'i-hugeicons-search-01',
      success: 'i-hugeicons-checkmark-circle-02',
      trash: 'i-hugeicons-delete-02',
      warning: 'i-hugeicons-alert-02',
    },
    button: {
      slots: { base: 'press font-medium' },
      defaultVariants: { color: 'neutral', size: 'sm' },
    },
    input: { defaultVariants: { size: 'sm' } },
    dashboardPanel: {
      slots: {
        root: 'min-h-0 h-svh lg:h-[calc(100svh-1rem)] lg:my-2 lg:me-2 bg-white lg:rounded-lg lg:ring-1 lg:ring-stone-200/80 lg:shadow-[0_1px_3px_rgb(12_10_9/0.04)] overflow-hidden lg:not-last:border-e-0',
        body: 'gap-7 p-4 sm:px-8 sm:pt-8 sm:pb-12 *:shrink-0',
      },
    },
    dashboardSidebar: {
      slots: {
        header: 'h-auto px-4 pt-5 pb-3',
        body: 'px-3 gap-6',
        footer: 'px-3 pb-3 pt-2',
      },
    },
    select: { defaultVariants: { size: 'sm' } },
  },
})
