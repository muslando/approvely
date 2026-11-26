// Primary buttons are ink-black (color="neutral"); `flame` is the single accent
// (needs action, revision, AI, data viz) — spec §5.
export default defineAppConfig({
  ui: {
    colors: {
      primary: 'flame',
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
      slots: { base: 'press font-medium rounded-[10px]' },
      defaultVariants: { color: 'neutral', size: 'md' },
    },
    input: { defaultVariants: { size: 'md' } },
    select: { defaultVariants: { size: 'md' } },
    selectMenu: { defaultVariants: { size: 'md' } },
    textarea: { defaultVariants: { size: 'md' } },
    // Floating white panel on the grey shell (layout "A").
    dashboardPanel: {
      slots: {
        root: 'min-h-0 h-[calc(100svh-3.25rem)] lg:h-[calc(100svh-1rem)] lg:my-2 lg:me-2 bg-white lg:rounded-[14px] lg:ring-1 lg:ring-line-2 overflow-hidden',
        body: 'gap-7 p-4 sm:px-8 sm:pt-7 sm:pb-12 *:shrink-0',
      },
    },
  },
})
