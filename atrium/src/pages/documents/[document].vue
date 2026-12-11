<script setup lang="ts">
import { integrationData, useAtriumIntegration } from '@refactor-circus/atrium'
import { firstError, statusColor, type Document, type Parse } from '../../components/api'

/**
 * The `tarmac.document` screen: one document (`tarmac.documents.show`), the
 * control that parses it (`tarmac.parses.store`) and opens the parse, and
 * its parses (`tarmac.parses.index`), newest first.
 */
const route = useRoute()
const { t, locale } = useI18n()
const { client } = useAtriumIntegration('tarmac')

const id = computed(() => String(route.params.document))
const document = shallowRef<Document | null>(null)
const parses = shallowRef<Parse[]>([])
const error = shallowRef<unknown>(null)
const pending = ref(true)
const parser = ref('')
const parsing = ref(false)
const parseError = shallowRef<unknown>(null)
const deleteFailed = ref(false)

const status = computed(() => atriumStatus(error.value))
const title = computed(() => document.value?.name ?? t('tarmac.document.title'))

async function load(): Promise<void> {
  if (!client) {
    return
  }

  pending.value = true
  error.value = null

  try {
    document.value = integrationData(await client.GET('/documents/{document}', { params: { path: { document: id.value } } })).data
    parses.value = integrationData(await client.GET('/documents/{document}/parses', { params: { path: { document: id.value } } })).data
  } catch (e) {
    document.value = null
    error.value = e
  } finally {
    pending.value = false
  }
}

async function parse(): Promise<void> {
  if (!client) {
    return
  }

  parsing.value = true
  parseError.value = null

  try {
    const body = parser.value.trim() === '' ? {} : { parser: parser.value.trim() }
    const started = integrationData(await client.POST('/documents/{document}/parses', { params: { path: { document: id.value } }, body: body as never })).data

    await navigateTo(`/tarmac/parses/${started.id}`)
  } catch (e) {
    parseError.value = e
  } finally {
    parsing.value = false
  }
}

async function destroy(): Promise<void> {
  if (!client) {
    return
  }

  deleteFailed.value = false

  try {
    integrationData(await client.DELETE('/documents/{document}', { params: { path: { document: id.value } } }))

    await navigateTo('/tarmac/documents')
  } catch {
    deleteFailed.value = true
  }
}

const when = (iso: string): string => new Date(iso).toLocaleString(locale.value)

watch(id, () => void load(), { immediate: true })

useHead({ title: () => title.value })
</script>

<template>
  <UDashboardPanel>
    <template #header>
      <UDashboardNavbar :title="title">
        <template #leading>
          <UButton to="/tarmac/documents" icon="i-lucide-arrow-left" color="neutral" variant="ghost" :aria-label="t('tarmac.back')" />
        </template>
        <template #right>
          <UButton v-if="document" color="error" variant="ghost" icon="i-lucide-trash-2" data-testid="tarmac-document-delete" @click="destroy">
            {{ t('tarmac.document.delete') }}
          </UButton>
        </template>
      </UDashboardNavbar>
    </template>
    <template #body>
      <AtriumIntegrationScreen screen-key="tarmac.document" :record="id">
        <div class="space-y-4" data-testid="tarmac-document-page">
          <AtriumNoAccess v-if="status === 403" />
          <UEmpty v-else-if="status === 404" icon="i-lucide-file-x" :title="t('tarmac.document.not_found')" :description="t('tarmac.document.not_found_description')" data-testid="tarmac-document-missing" />
          <UAlert v-else-if="error" color="error" :title="t('tarmac.document.load_failed')" data-testid="tarmac-document-failed" />
          <USkeleton v-else-if="pending && !document" class="h-24" />
          <template v-else-if="document">
            <UAlert v-if="deleteFailed" color="error" :title="t('tarmac.document.delete_failed')" data-testid="tarmac-document-delete-failed" />

            <UCard>
              <form class="flex flex-wrap items-end gap-3" data-testid="tarmac-parse-form" @submit.prevent="parse">
                <UFormField :label="t('tarmac.document.parser')" name="parser">
                  <UInput v-model="parser" :placeholder="t('tarmac.document.parser_default')" class="w-56" data-testid="tarmac-parse-parser" />
                </UFormField>
                <UButton type="submit" icon="i-lucide-scan-text" :loading="parsing" data-testid="tarmac-parse-submit">
                  {{ t('tarmac.document.parse') }}
                </UButton>
              </form>
              <UAlert v-if="parseError" class="mt-3" color="error" :title="firstError(parseError) ?? t('tarmac.document.parse_failed')" data-testid="tarmac-parse-failed" />
            </UCard>

            <h2 class="font-medium">{{ t('tarmac.document.parses') }}</h2>
            <UEmpty v-if="parses.length === 0" icon="i-lucide-scan-text" :title="t('tarmac.document.no_parses')" :description="t('tarmac.document.no_parses_description')" data-testid="tarmac-parses-empty" />
            <div v-else class="space-y-2" data-testid="tarmac-parses">
              <UCard v-for="item in parses" :key="item.id" :data-testid="`tarmac-parse-${item.id}`">
                <div class="flex min-w-0 flex-wrap items-center justify-between gap-3">
                  <p class="text-sm">
                    <UBadge :color="statusColor(item.status)" variant="subtle" size="sm" :label="t(`tarmac.status.${item.status}`)" />
                    <UBadge class="ms-2" color="neutral" variant="outline" size="sm" :label="item.parser" />
                    <span v-if="item.page_count" class="ms-2 text-muted tabular-nums">{{ t('tarmac.document.pages', { count: item.page_count }) }}</span>
                    <span class="ms-2 text-muted tabular-nums">{{ when(item.created_at) }}</span>
                  </p>
                  <UButton :to="`/tarmac/parses/${item.id}`" color="neutral" variant="subtle" trailing-icon="i-lucide-arrow-right" data-testid="tarmac-parse-open">
                    {{ t('tarmac.open') }}
                  </UButton>
                </div>
              </UCard>
            </div>
          </template>
        </div>
      </AtriumIntegrationScreen>
    </template>
  </UDashboardPanel>
</template>
