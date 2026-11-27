// Primary buttons are ink-black (color="neutral"); `flame` is the single accent
// (needs action, revision, AI, data viz) — spec §5.

/**
 * Dropdown / context menus.
 * - Icons one step down (theme: 20px icon on 14px text at md), matching the button override.
 * - Icon colour is fixed: the theme brightens it on highlight, we keep normal = hover
 *   (row background already signals hover). Colored rows (e.g. error) stay full-strength.
 *   Classes here are appended after the theme's (tv `extend`), so they win the merge.
 */
// Literal class strings (not built at runtime) so Tailwind's scanner picks them up.
const menuTheme = {
  slots: { content: 'rounded-[14px]', item: 'items-center before:rounded-[8px] max-lg:min-h-11' },
  variants: {
    size: { md: { itemLeadingIcon: 'size-4' }, lg: { itemLeadingIcon: 'size-[18px]' } },
    active: { false: { itemLeadingIcon: 'text-muted group-data-highlighted:text-muted group-data-[state=open]:text-muted' } },
  },
  compoundVariants: [
    { color: 'error' as const, active: false, class: { itemLeadingIcon: 'text-error group-data-highlighted:text-error group-data-[state=open]:text-error' } },
  ],
}

const backdrop = 'bg-black/30 supports-backdrop-filter:backdrop-blur-sm'

export default defineAppConfig({
  ui: {
    modal: {
      // Mobile: the 44px close button would sit lower than the title; centre it on the 64px header row.
      slots: { close: 'max-lg:top-2.5 max-lg:end-3' },
      // Radius lives on the fullscreen=false variant in the theme, so it is overridden there.
      variants: { overlay: { true: { overlay: backdrop } }, fullscreen: { false: { content: 'rounded-[14px]' } } },
      // Fullscreen sheets fade: the theme's scale-in/out shrinks the whole screen and drags the header down on close.
      compoundVariants: [
        { transition: true, fullscreen: true, class: { content: 'data-[state=open]:animate-[fade-in_150ms_var(--ease-out)] data-[state=closed]:animate-[fade-out_150ms_var(--ease-out)]' } },
      ],
    },
    slideover: { slots: { overlay: backdrop } },
    // Radius scale: cards and floating surfaces 14px, controls 10px, nested rows 8px.
    drawer: { slots: { overlay: backdrop } }, // 14px top corners: see main.css (theme sets them in a compound variant)
    // Mobile: the close button grows to a 44px target; centre the row and give that growth back as negative margin.
    toast: { slots: { root: 'rounded-[14px] max-lg:items-center max-lg:py-3', close: 'max-lg:-my-2 max-lg:-me-2' } },
    popover: { slots: { content: 'rounded-[14px]' } },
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
      eyeOff: 'i-hugeicons-view-off-slash',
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
    // Below lg every control is at least 44px tall (touch target); desktop sizes unchanged.
    button: {
      slots: { base: 'font-medium rounded-[10px] max-lg:min-h-11 max-lg:min-w-11 max-lg:justify-center' },
      // Icons one step smaller than Nuxt UI's defaults so they sit at text weight, not above it.
      variants: {
        size: {
          xs: { leadingIcon: 'size-3', trailingIcon: 'size-3' },
          sm: { leadingIcon: 'size-3.5', trailingIcon: 'size-3.5' },
          md: { leadingIcon: 'size-4', trailingIcon: 'size-4' },
          lg: { leadingIcon: 'size-4', trailingIcon: 'size-4' },
          xl: { leadingIcon: 'size-5', trailingIcon: 'size-5' },
        },
      },
      defaultVariants: { color: 'neutral', size: 'md' },
    },
    // Fields share the button's 10px corners (theme default rounded-md ≈ 15px reads as a pill next to buttons).
    input: { slots: { base: 'rounded-[10px] max-lg:min-h-11' }, defaultVariants: { size: 'md' } },
    // Option rows: icon + label vertically centred; highlight 8px corners, not the theme's pill (--ui-radius makes rounded-md ~15px on 30px rows).
    select: { slots: { content: 'rounded-[14px]', base: 'rounded-[10px] max-lg:min-h-11', item: 'items-center before:rounded-[8px] max-lg:min-h-11' }, defaultVariants: { size: 'md' } },
    selectMenu: { slots: { content: 'rounded-[14px]', base: 'rounded-[10px] max-lg:min-h-11', item: 'items-center before:rounded-[8px] max-lg:min-h-11' }, defaultVariants: { size: 'md' } },
    inputMenu: { slots: { base: 'rounded-[10px]', item: 'items-center before:rounded-[8px]' } },
    dropdownMenu: menuTheme,
    contextMenu: menuTheme,
    commandPalette: { slots: { item: 'items-center before:rounded-[8px]' } },
    textarea: { slots: { base: 'rounded-[10px]' }, defaultVariants: { size: 'md' } },
    // Floating white panel on the grey shell (layout "A").
    dashboardPanel: {
      slots: {
        // Mobile: flex-1 fills the space the layout leaves between nav bar and tab bar.
        root: 'min-h-0 lg:h-[calc(100svh-1rem)] lg:my-2 lg:me-2 bg-white lg:rounded-[14px] lg:ring-1 lg:ring-line-2 overflow-hidden',
        body: '[scrollbar-gutter:stable] gap-7 px-5 pt-3 pb-8 sm:px-8 sm:pt-7 sm:pb-12 *:shrink-0',
      },
    },
  },
})
