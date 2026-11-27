<script setup lang="ts">
/** Search field with a trailing clear (×) button that shows once there is text. */
defineOptions({ inheritAttrs: false })
const model = defineModel<string>({ required: true })
const input = useTemplateRef<{ inputRef?: HTMLInputElement }>('input')

function clear() {
  model.value = ''
  input.value?.inputRef?.focus()
}
</script>

<template>
  <UInput
    ref="input"
    v-model="model"
    v-bind="$attrs"
    icon="i-hugeicons-search-01"
    :ui="{ trailing: 'pe-1' }"
    @keydown.esc="model && (clear(), $event.stopPropagation())"
  >
    <template v-if="model" #trailing>
      <UButton variant="ghost" color="neutral" size="xs" square icon="i-hugeicons-cancel-01" aria-label="Aramayı temizle" @click="clear" />
    </template>
  </UInput>
</template>
