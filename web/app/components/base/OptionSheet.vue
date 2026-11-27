<script setup lang="ts">
/** Mobile stand-in for a dropdown: a bottom sheet of 52px choice rows, a tick on the chosen ones. */
export type OptionRow = { label: string, checked?: boolean, onSelect: () => void }
defineProps<{ title: string, groups: OptionRow[][] }>()
const open = defineModel<boolean>('open', { default: false })
const mobile = useIsMobile()
watch(mobile, m => { if (!m) open.value = false })
</script>

<template>
  <UDrawer v-model:open="open" :title="title" :ui="{ content: 'max-h-[85svh]' }">
    <template #content>
      <div class="overflow-y-auto px-4 pt-1 pb-[calc(env(safe-area-inset-bottom)+16px)]">
        <h2 class="px-3 pt-2 pb-3 text-[17px] font-semibold text-ink">{{ title }}</h2>
        <ul v-for="(g, gi) in groups" :key="gi" :class="gi > 0 && 'mt-2 border-t border-line-2 pt-2'">
          <li v-for="o in g" :key="o.label">
            <button
              type="button"
              class="flex min-h-[52px] w-full items-center gap-3 rounded-[10px] px-3 text-left text-[15px] transition-colors active:bg-side"
              :class="o.checked ? 'font-semibold text-ink' : 'text-ink-2'"
              @click="o.onSelect(); open = false"
            >
              <span class="flex-1">{{ o.label }}</span>
              <UIcon v-if="o.checked" name="i-hugeicons-tick-02" class="size-5 text-ink" />
            </button>
          </li>
        </ul>
      </div>
    </template>
  </UDrawer>
</template>
