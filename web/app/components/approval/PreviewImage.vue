<script setup lang="ts">
/** Image slot of a channel preview: placeholder, the AI image, or a "generating" state over either. */
const props = defineProps<{ src: string | null, loading: boolean, ai?: boolean, disabled?: boolean, label: string, hint?: string }>()
defineEmits<{ generate: [], remove: [] }>()

// Fade the new image in once it has decoded, instead of popping. A cached or server-rendered
// image can finish loading before hydration, so its load event is missed: check on mount too.
const loaded = ref(false)
const img = useTemplateRef<HTMLImageElement>('img')
onMounted(() => { if (img.value?.complete && img.value.naturalWidth) loaded.value = true })
const action = 'inline-flex h-7 items-center gap-1 rounded-md bg-white px-2 text-xs font-medium text-ink shadow-[0_0_0_1px_#ECEBE9] transition-colors hover:bg-thead'
watch(() => props.src, () => { loaded.value = false })
</script>

<template>
  <div class="relative overflow-hidden bg-thead">
    <img
      v-if="src"
      ref="img"
      :src="src"
      :alt="label"
      class="size-full object-cover transition-[opacity,filter] duration-500"
      :class="[loaded ? 'opacity-100' : 'opacity-0', loading && 'blur-md saturate-50']"
      @load="loaded = true"
    >
    <!-- Sized by the slot itself (container query): narrow slots (banner half, phone) get tight padding
         and drop the label, so the button always fits on one line. -->
    <div v-else class="@container grid size-full place-items-center bg-[repeating-linear-gradient(135deg,#F4F4F3_0_14px,#EEEEEC_14px_15px)] text-center text-stone-600">
      <div v-if="!loading" class="px-3 @[280px]:px-8">
        <UIcon name="i-hugeicons-image-01" class="size-6 text-faint" />
        <b class="mt-1 line-clamp-2 text-[13px] font-semibold text-balance @max-[220px]:hidden">{{ label }}</b>
        <small v-if="hint && !ai" class="text-[11px] text-faint">{{ hint }}</small>
        <UButton
          v-if="ai"
          size="xs"
          color="neutral"
          variant="outline"
          icon="i-hugeicons-ai-magic"
          :disabled="disabled"
          class="mt-2.5 bg-white whitespace-nowrap"
          @click="$emit('generate')"
        >
          Görsel oluştur
        </UButton>
      </div>
    </div>

    <!-- Generating: skeleton tint + a light sweep, label in the middle. -->
    <Transition enter-from-class="opacity-0" leave-to-class="opacity-0" enter-active-class="transition-opacity duration-300" leave-active-class="transition-opacity duration-300">
      <div v-if="loading" class="absolute inset-0 grid place-items-center bg-flame-50/70" role="status" aria-live="polite">
        <div class="generating-sweep absolute inset-0" />
        <span class="relative inline-flex items-center gap-1.5 rounded-md bg-white px-2.5 py-1.5 text-xs font-medium text-ink shadow-[0_0_0_1px_#ECEBE9]">
          <UIcon name="i-hugeicons-ai-magic" class="generating-icon size-3.5 text-flame-600" />
          Görsel oluşturuluyor…
        </span>
      </div>
    </Transition>

    <div v-if="src && ai && !loading" class="absolute top-2 right-2 flex gap-1.5">
      <button type="button" :class="action" aria-label="Görseli kaldır" @click="$emit('remove')">
        <UIcon name="i-hugeicons-delete-02" class="size-3.5" />
      </button>
      <button type="button" :class="action" @click="$emit('generate')">
        <UIcon name="i-hugeicons-refresh" class="size-3.5" />Yenile
      </button>
    </div>
  </div>
</template>

<style scoped>
.generating-sweep {
  background: linear-gradient(110deg, transparent 30%, rgb(255 255 255 / 0.65) 50%, transparent 70%);
  background-size: 250% 100%;
  animation: sweep 1.6s ease-in-out infinite;
}
.generating-icon { animation: pulse 1.6s ease-in-out infinite; }
@keyframes sweep { from { background-position: 125% 0; } to { background-position: -125% 0; } }
@keyframes pulse { 50% { opacity: 0.4; transform: scale(0.85); } }
@media (prefers-reduced-motion: reduce) {
  .generating-sweep, .generating-icon { animation: none; }
}
</style>
