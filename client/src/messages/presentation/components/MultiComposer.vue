<!-- English description: Renders the real multi-send composer and forwards payloads to the backend bridge used by the PHP messages page. -->
<template>
  <div class="flex h-full min-h-0 w-full flex-col overflow-hidden bg-[var(--bg-surface)]">
    <div class="border-b border-[var(--border-light)] px-5 py-5">
      <div class="flex items-center gap-3">
        <UButton
          variant="ghost"
          color="neutral"
      class="md:hidden -ml-2 h-10 w-10 shrink-0 justify-center rounded-full p-0 text-[var(--text-secondary)] hover:bg-[var(--bg-surface-hover)]"
          @click="$emit('close')"
        >
          <Icon name="i-ph-arrow-left-bold" class="h-5 w-5" />
        </UButton>
        <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--text-secondary)]">
          {{ $t("pages.messagesPage.composeTitle") }}
        </p>
      </div>
      <h3 class="mt-2 text-lg font-black text-[var(--text-primary)]">
        {{ $t("pages.messagesPage.sendMultiple") }}
      </h3>
      <p class="mt-2 text-sm leading-6 text-[var(--text-secondary)]">
        {{ $t("pages.messagesPage.multiComposerDescription") }}
      </p>
    </div>

    <div class="scrollbar-hide flex-1 space-y-5 overflow-y-auto px-5 py-5">
      <section>
        <div class="flex items-center justify-between gap-3">
          <p class="text-sm font-black text-[var(--text-primary)]">
            {{ $t("pages.messagesPage.sendTo") }}
          </p>
          <span class="text-xs font-semibold text-[var(--text-secondary)]">
            {{ selectedCountLabel }}
          </span>
        </div>

        <div v-if="recipients.length > 0" class="mt-3 flex flex-wrap gap-2">
          <UBadge
            v-for="recipient in recipients.slice(0, 8)"
            :key="recipient.id"
            color="primary"
            variant="soft"
            class="rounded-full px-3 py-1 font-semibold"
          >
            {{ recipient.name }}
          </UBadge>
          <UBadge
            v-if="recipients.length > 8"
            color="neutral"
            variant="soft"
            class="rounded-full px-3 py-1 font-semibold"
          >
            +{{ recipients.length - 8 }}
          </UBadge>
        </div>

        <div v-else class="mt-3 rounded-[18px] border border-dashed border-[var(--border-light)] bg-[var(--bg-muted)] px-4 py-4 text-sm text-[var(--text-secondary)]">
          {{ $t("pages.messagesPage.noRecipientsSelected") }}
        </div>
      </section>

      <section>
        <label class="mb-2 block text-sm font-black text-[var(--text-primary)]">
          {{ $t("pages.messagesPage.content") }}
        </label>
        <textarea
          v-model="textModel"
          rows="4"
          class="w-full rounded-[20px] border border-[var(--border-light)] bg-[var(--bg-muted)] px-4 py-3 text-sm text-[var(--text-primary)] outline-none transition focus:border-[var(--border-strong)] focus:bg-[var(--bg-surface)]"
          :placeholder="$t('pages.messagesPage.messagePlaceholder')"
        />
      </section>

      <section class="space-y-3">
        <div class="flex items-center justify-between gap-3">
          <label class="text-sm font-black text-[var(--text-primary)]">
            {{ $t("pages.messagesPage.attachmentLabel") }}
          </label>
          <span class="text-xs font-semibold text-[var(--text-secondary)]">
            {{ $t("pages.messagesPage.attachmentOptional") }}
          </span>
        </div>

        <input
          ref="fileInput"
          type="file"
          class="block w-full rounded-[16px] border border-dashed border-[var(--border-light)] bg-[var(--bg-muted)] px-4 py-3 text-sm text-[var(--text-secondary)] file:mr-3 file:rounded-full file:border-0 file:bg-[var(--bg-surface-active)] file:px-4 file:py-2 file:font-semibold file:text-[var(--text-brand)] hover:file:bg-[var(--bg-surface-hover)]"
          @change="handleFileChange"
        >

        <div v-if="fileModel" class="flex items-center justify-between gap-3 rounded-[18px] border border-[var(--border-light)] bg-[var(--bg-muted)] px-4 py-3">
          <div class="min-w-0">
            <p class="truncate text-sm font-semibold text-[var(--text-primary)]">
              {{ fileModel.name }}
            </p>
            <p class="text-xs text-[var(--text-secondary)]">
              {{ formatBytes(fileModel.size) }}
            </p>
          </div>

          <UButton
            variant="soft"
            color="neutral"
            size="sm"
            class="rounded-full px-4 font-semibold"
            @click="clearFile"
          >
            {{ $t("pages.messagesPage.removeAttachment") }}
          </UButton>
        </div>
      </section>

      <div
        v-if="statusMessage"
        class="rounded-[18px] px-4 py-3 text-sm font-semibold"
        :class="statusClass"
      >
        {{ statusMessage }}
      </div>
    </div>

    <div class="flex items-center justify-between gap-3 border-t border-[var(--border-light)] px-5 py-4">
      <p class="text-xs font-semibold text-[var(--text-secondary)]">
        {{ $t("pages.messagesPage.multiSubmitHint") }}
      </p>

      <UButton
        class="rounded-full px-5 font-semibold"
        :disabled="pending || !canSubmit"
        @click="$emit('send')"
      >
        <template #leading>
          <Icon name="i-ph-paper-plane-tilt-bold" class="h-4 w-4" />
        </template>
        {{ pending ? $t("pages.messagesPage.multiSendingButton") : $t("pages.messagesPage.sendMessage") }}
      </UButton>
    </div>
  </div>
</template>

<script setup lang="ts">
import type { MessageContact } from "../../domain/types/messages.types"

const textModel = defineModel<string>("text", { default: "" })
const fileModel = defineModel<File | null>("file", { default: null })

const props = defineProps<{
  pending?: boolean
  recipients: MessageContact[]
  statusMessage?: string
  statusTone?: "neutral" | "success" | "warning" | "error"
}>()

defineEmits<{
  send: []
  close: []
}>()

const { t } = useI18n()
const fileInput = ref<HTMLInputElement | null>(null)

const canSubmit = computed(() =>
  props.recipients.length > 0
  && (textModel.value.trim().length > 0 || Boolean(fileModel.value)),
)

const selectedCountLabel = computed(() =>
  t("pages.messagesPage.selectedRecipientsCount", {
    count: props.recipients.length,
  }),
)

const statusClass = computed(() => {
  if (props.statusTone === "success") {
    return "bg-[color-mix(in_srgb,var(--color-success)_10%,transparent)] text-[var(--text-success)]"
  }

  if (props.statusTone === "warning") {
    return "bg-[color-mix(in_srgb,var(--color-warning)_12%,transparent)] text-[var(--color-warning)]"
  }

  if (props.statusTone === "error") {
    return "bg-[color-mix(in_srgb,var(--color-error)_10%,transparent)] text-[var(--text-danger)]"
  }

  return "bg-[var(--bg-muted)] text-[var(--text-primary)]"
})

function handleFileChange(event: Event) {
  const input = event.target as HTMLInputElement
  fileModel.value = input.files?.[0] ?? null
}

function clearFile() {
  fileModel.value = null

  if (fileInput.value) {
    fileInput.value.value = ""
  }
}

function formatBytes(size: number) {
  if (size < 1024) {
    return `${size} B`
  }

  if (size < 1024 * 1024) {
    return `${(size / 1024).toFixed(1)} KB`
  }

  return `${(size / (1024 * 1024)).toFixed(1)} MB`
}
</script>
