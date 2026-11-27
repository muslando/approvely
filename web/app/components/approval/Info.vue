<script setup lang="ts">
import type { ContentDetail, InfoDraft, NamedRef } from '~/types/api'

/** "Bilgiler" card. In edit mode (AM, editable states) title/due/assignee become inputs. */
const props = defineProps<{ content: ContentDetail, mode: 'am' | 'client', editing?: boolean, managers?: NamedRef[] }>()
const draft = defineModel<InfoDraft>('draft', { required: true })
const managerItems = computed(() => (props.managers ?? []).map(m => ({ label: m.name, value: m.id })))
</script>

<template>
  <BaseCard title="Bilgiler">
    <div v-if="editing" class="space-y-3">
      <UFormField label="Başlık" size="sm"><UInput v-model="draft.title" size="md" class="w-full" /></UFormField>
      <UFormField label="Teslim" size="sm"><BaseDatePicker v-model="draft.due_date" size="md" /></UFormField>
      <UFormField label="Sorumlu" size="sm"><USelect v-model="draft.assignee_id" :items="managerItems" size="md" class="w-full" /></UFormField>
    </div>
    <dl v-else class="grid grid-cols-[auto_1fr] gap-x-3.5 gap-y-2.5 text-[13px]">
      <template v-if="mode === 'am'">
        <dt class="text-muted">Müşteri</dt><dd class="flex items-center justify-end gap-1.5 truncate font-medium text-ink"><BaseCustomerMark v-if="content.customer" :id="content.customer.id" :size="20" />{{ content.customer?.name }}</dd>
      </template>
      <dt class="text-muted">Kanal</dt>
      <dd class="flex justify-end"><BaseChannelIcon :type="content.type" label class="text-[13px] font-medium text-ink" /></dd>
      <dt class="text-muted">{{ mode === 'am' ? 'Teslim' : 'Yayın' }}</dt>
      <dd class="text-right font-medium" :class="content.is_overdue ? 'text-late' : 'text-ink'">
        {{ formatDate(content.due_date) }}<template v-if="content.is_overdue"> · {{ dueLabel(content.due_date, true) }}</template>
      </dd>
      <dt class="text-muted">Sorumlu</dt>
      <dd class="flex items-center justify-end gap-1.5 truncate font-medium text-ink"><BaseAvatar :name="content.assignee?.name" :src="content.assignee?.avatar_url" :size="20" />{{ content.assignee?.name }}</dd>
      <dt class="text-muted">Sürüm</dt>
      <dd class="text-right font-medium text-ink">{{ content.version ? `v${content.version}` : 'Henüz gönderilmedi' }}</dd>
    </dl>
  </BaseCard>
</template>
