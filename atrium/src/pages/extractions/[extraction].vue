<script setup lang="ts">
import { integrationData, useAtriumIntegration } from '@refactor-circus/atrium'
import { isSettled, POLL_MS, shown, statusColor, type Extraction } from '../../components/api'

/**
 * The `tarmac.extraction` screen: one extraction
 * (`tarmac.extractions.show`), polled until it settles: each field with its
 * value, the blocks it cites and why it needs review, then the values shaped
 * as the schema.
 */
const route = useRoute()
const { t } = useI18n()
const { client } = useAtriumIntegration('tarmac')

const id = computed(() => String(route.params.extraction))
const extraction = shallowRef<Extraction | null>(null)
const error = shallowRef<unknown>(null)
const pending = ref(true)
let timer: ReturnType<typeof setTimeout> | null = null

const status = computed(() => atriumStatus(error.value))
const fields = computed(() => extraction.value?.fields ?? [])

async function load(): Promise<void> {
  if (!client) {
    return
  }

  error.value = null

  try {
    extraction.value = integrationData(await client.GET('/extractions/{extraction}', { params: { path: { extraction: id.value } } })).data

    if (!isSettled(extraction.value.status)) {
      timer = setTimeout(() => void load(), POLL_MS)
    }
  } catch (e) {
    extraction.value = null
    error.value = e
  } finally {
    pending.value = false
  }
}

watch(id, () => void load(), { immediate: true })

onBeforeUnmount(() => {
  if (timer !== null) {
    clearTimeout(timer)
  }
})

useHead({ title: () => t('tarmac.extraction.title') })
</script>

<template>
  <UDashboardPanel>
    <template #header>
      <UDashboardNavbar :title="t('tarmac.extraction.title')">
        <template #leading>
          <UButton :to="extraction ? `/tarmac/parses/${extraction.parse}` : '/tarmac/documents'" icon="i-lucide-arrow-left" color="neutral" variant="ghost" :aria-label="t('tarmac.back')" />
        </template>
      </UDashboardNavbar>
    </template>
    <template #body>
      <AtriumIntegrationScreen screen-key="tarmac.extraction" :record="id">
        <div class="space-y-4" data-testid="tarmac-extraction-page">
          <AtriumNoAccess v-if="status === 403" />
          <UEmpty v-else-if="status === 404" icon="i-lucide-file-x" :title="t('tarmac.extraction.not_found')" :description="t('tarmac.extraction.not_found_description')" data-testid="tarmac-extraction-missing" />
          <UAlert v-else-if="error" color="error" :title="t('tarmac.extraction.load_failed')" data-testid="tarmac-extraction-failed" />
          <USkeleton v-else-if="pending && !extraction" class="h-24" />
          <template v-else-if="extraction">
            <p>
              <UBadge :color="statusColor(extraction.status)" variant="subtle" :label="t(`tarmac.status.${extraction.status}`)" data-testid="tarmac-extraction-status" />
              <UBadge v-if="extraction.needs_review" class="ms-2" color="warning" variant="subtle" icon="i-lucide-triangle-alert" :label="t('tarmac.extract.needs_review')" data-testid="tarmac-extraction-review" />
            </p>

            <UAlert v-if="extraction.status === 'failed'" color="error" :title="t('tarmac.extraction.failed')" :description="extraction.failure ?? undefined" data-testid="tarmac-extraction-failure" />
            <UAlert v-else-if="!isSettled(extraction.status)" color="info" icon="i-lucide-loader" :title="t('tarmac.extraction.working')" data-testid="tarmac-extraction-working" />
            <template v-else>
              <h2 class="font-medium">{{ t('tarmac.extraction.fields') }}</h2>
              <UEmpty v-if="fields.length === 0" icon="i-lucide-list-x" :title="t('tarmac.extraction.no_fields')" data-testid="tarmac-fields-empty" />
              <div v-else class="space-y-2" data-testid="tarmac-fields">
                <UCard v-for="field in fields" :key="field.path" :data-testid="`tarmac-field-${field.path}`">
                  <div class="flex min-w-0 flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                      <p class="font-mono text-sm text-muted">{{ field.path }}</p>
                      <p class="break-words font-medium" data-testid="tarmac-field-value">{{ field.value === null ? t('tarmac.extraction.no_value') : shown(field.value) }}</p>
                      <p class="mt-1 text-sm text-muted">
                        <span v-if="field.blocks.length === 0">{{ t('tarmac.extraction.nothing_cited') }}</span>
                        <UBadge v-for="block in field.blocks" :key="block.reference" class="me-1" color="neutral" variant="outline" size="sm" :label="`${block.reference} · ${t('tarmac.extraction.cited', { page: block.page })}`" />
                        <span v-if="field.confidence !== null" class="ms-1 tabular-nums">{{ t('tarmac.parse.confidence', { percent: Math.round(field.confidence * 100) }) }}</span>
                      </p>
                    </div>
                    <div class="flex flex-wrap gap-1">
                      <UBadge v-for="reason in field.reasons" :key="reason" color="warning" variant="subtle" size="sm" :label="t(`tarmac.extraction.reasons.${reason}`)" :data-testid="`tarmac-reason-${reason}`" />
                      <UBadge v-if="!field.needs_review" color="success" variant="subtle" size="sm" icon="i-lucide-check" :label="t('tarmac.status.completed')" />
                    </div>
                  </div>
                </UCard>
              </div>

              <h2 class="font-medium">{{ t('tarmac.extraction.result') }}</h2>
              <UCard>
                <pre class="overflow-x-auto text-sm" data-testid="tarmac-extraction-result">{{ JSON.stringify(extraction.result, null, 2) }}</pre>
              </UCard>
            </template>
          </template>
        </div>
      </AtriumIntegrationScreen>
    </template>
  </UDashboardPanel>
</template>
