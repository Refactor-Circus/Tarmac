<script setup lang="ts">
import { integrationData, useAtriumIntegration } from '@refactor-circus/atrium'
import { firstError, toBase64, type Document } from '../../components/api'

/**
 * The `tarmac.documents` screen: the upload (`tarmac.documents.store`),
 * which opens the new document, and the documents the person may read
 * (`tarmac.documents.index`), newest first.
 */
const { t, locale } = useI18n()
const { client } = useAtriumIntegration('tarmac')

const documents = shallowRef<Document[]>([])
const next = shallowRef<string | null>(null)
const error = shallowRef<unknown>(null)
const pending = ref(true)
const uploading = ref(false)
const uploadError = shallowRef<unknown>(null)

useHead({ title: () => t('tarmac.title') })

const uploadMessage = computed(() => {
  if (uploadError.value === null) {
    return null
  }

  return atriumStatus(uploadError.value) === 403 ? t('tarmac.documents.forbidden') : (firstError(uploadError.value) ?? t('tarmac.documents.upload_failed'))
})

async function load(cursor: string | null = null): Promise<void> {
  if (!client) {
    return
  }

  pending.value = true
  error.value = null

  try {
    const page = integrationData(await client.GET('/documents', { params: { query: cursor === null ? {} : { cursor } } }))

    documents.value = cursor === null ? page.data : [...documents.value, ...page.data]
    next.value = page.meta?.next_cursor ?? null
  } catch (e) {
    error.value = e
  } finally {
    pending.value = false
  }
}

async function upload(file: File | null | undefined): Promise<void> {
  if (!client || !file) {
    return
  }

  uploading.value = true
  uploadError.value = null

  try {
    const stored = integrationData(await client.POST('/documents', { body: { name: file.name, content: await toBase64(file) } as never })).data

    await navigateTo(`/tarmac/documents/${stored.id}`)
  } catch (e) {
    uploadError.value = e
  } finally {
    uploading.value = false
  }
}

function picked(event: Event): void {
  void upload((event.target as HTMLInputElement | null)?.files?.[0])
}

const when = (iso: string): string => new Date(iso).toLocaleString(locale.value)

defineExpose({ upload })

onMounted(() => void load())
</script>

<template>
  <UDashboardPanel>
    <template #header>
      <UDashboardNavbar :title="t('tarmac.title')" />
    </template>
    <template #body>
      <AtriumIntegrationScreen screen-key="tarmac.documents">
        <div class="space-y-4" data-testid="tarmac-documents-page">
          <UCard>
            <UFormField :label="t('tarmac.documents.upload')" :description="t('tarmac.documents.file')" name="file">
              <UInput type="file" accept="application/pdf,image/png,image/jpeg,image/webp" :disabled="uploading" class="w-full" data-testid="tarmac-upload-file" @change="picked" />
            </UFormField>
            <UAlert v-if="uploadMessage" class="mt-3" color="error" :title="uploadMessage" data-testid="tarmac-upload-failed" />
          </UCard>

          <AtriumNoAccess v-if="atriumStatus(error) === 403" />
          <UAlert v-else-if="error" color="error" :title="t('tarmac.documents.load_failed')" data-testid="tarmac-documents-failed" />
          <USkeleton v-else-if="pending && documents.length === 0" class="h-24" />
          <UEmpty
            v-else-if="documents.length === 0"
            icon="i-lucide-file-scan"
            :title="t('tarmac.documents.empty')"
            :description="t('tarmac.documents.empty_description')"
            data-testid="tarmac-documents-empty"
          />
          <div v-else class="space-y-2" data-testid="tarmac-documents">
            <UCard v-for="document in documents" :key="document.id" :data-testid="`tarmac-document-${document.id}`">
              <div class="flex min-w-0 flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                  <p class="truncate font-medium">{{ document.name }}</p>
                  <p class="text-sm text-muted">
                    <UBadge color="neutral" variant="subtle" size="sm" :label="document.mime_type" />
                    <span class="ms-2 tabular-nums">{{ t('tarmac.documents.bytes', { bytes: document.bytes.toLocaleString(locale) }) }}</span>
                    <span class="ms-2 tabular-nums">{{ when(document.created_at) }}</span>
                  </p>
                </div>
                <UButton :to="`/tarmac/documents/${document.id}`" color="neutral" variant="subtle" trailing-icon="i-lucide-arrow-right" data-testid="tarmac-document-open">
                  {{ t('tarmac.open') }}
                </UButton>
              </div>
            </UCard>
            <UButton v-if="next" color="neutral" variant="ghost" :loading="pending" data-testid="tarmac-documents-more" @click="load(next)">
              {{ t('tarmac.more') }}
            </UButton>
          </div>
        </div>
      </AtriumIntegrationScreen>
    </template>
  </UDashboardPanel>
</template>
