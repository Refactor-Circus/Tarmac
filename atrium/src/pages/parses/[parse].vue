<script setup lang="ts">
import { integrationData, useAtriumIntegration } from '@refactor-circus/atrium'
import TarmacPageMap from '../../components/TarmacPageMap.vue'
import { byPage, firstError, isSettled, POLL_MS, statusColor, type Analysis, type Extraction, type Parse } from '../../components/api'

/**
 * The `tarmac.parse` screen: one parse (`tarmac.parses.show`), polled until
 * it settles. Its blocks are listed page by page beside a map of where each
 * sits; picking one marks it on the map. Below are the form that extracts
 * the fields of a schema (`tarmac.extractions.store`), the extractions made
 * so far, and the analyses of the parse (`tarmac.analyses.*`): its outline,
 * a proposed schema, which fills the form, and a split into documents.
 */
const route = useRoute()
const { t } = useI18n()
const { client } = useAtriumIntegration('tarmac')

const id = computed(() => String(route.params.parse))
const parse = shallowRef<Parse | null>(null)
const extractions = shallowRef<Extraction[]>([])
const analyses = shallowRef<Analysis[]>([])
const error = shallowRef<unknown>(null)
const pending = ref(true)
const chosen = ref<string[]>([])
const form = reactive({ schema: '', instructions: '', firstPage: '', lastPage: '' })
const extractError = ref<string | null>(null)
const extracting = ref(false)
const types = ref('')
const analysisError = ref<string | null>(null)
const analysing = ref(false)
let timer: ReturnType<typeof setTimeout> | null = null

const status = computed(() => atriumStatus(error.value))
const pages = computed(() => byPage(parse.value?.blocks ?? []))
const path = computed(() => ({ params: { path: { parse: id.value } } }))

async function load(): Promise<void> {
  if (!client) {
    return
  }

  error.value = null

  try {
    parse.value = integrationData(await client.GET('/parses/{parse}', path.value)).data

    if (isSettled(parse.value.status)) {
      await related()
    } else {
      timer = setTimeout(() => void load(), POLL_MS)
    }
  } catch (e) {
    parse.value = null
    error.value = e
  } finally {
    pending.value = false
  }
}

/** The extractions and analyses of the parse; asked again while any is still being worked on. */
async function related(): Promise<void> {
  if (!client) {
    return
  }

  extractions.value = integrationData(await client.GET('/parses/{parse}/extractions', path.value)).data
  analyses.value = integrationData(await client.GET('/parses/{parse}/analyses', path.value)).data

  if ([...extractions.value, ...analyses.value].some(item => !isSettled(item.status))) {
    timer = setTimeout(() => void related().catch(() => undefined), POLL_MS)
  }
}

function pick(reference: string): void {
  chosen.value = chosen.value.includes(reference) ? [] : [reference]
}

async function extract(): Promise<void> {
  if (!client) {
    return
  }

  extractError.value = null

  let schema: unknown

  try {
    schema = JSON.parse(form.schema)
  } catch {
    extractError.value = t('tarmac.extract.bad_json')

    return
  }

  extracting.value = true

  try {
    const body = {
      schema,
      ...(form.instructions.trim() === '' ? {} : { instructions: form.instructions.trim() }),
      ...(form.firstPage === '' ? {} : { first_page: Number(form.firstPage) }),
      ...(form.lastPage === '' ? {} : { last_page: Number(form.lastPage) })
    }
    const started = integrationData(await client.POST('/parses/{parse}/extractions', { ...path.value, body: body as never })).data

    await navigateTo(`/tarmac/extractions/${started.id}`)
  } catch (e) {
    extractError.value = firstError(e) ?? t('tarmac.extract.failed')
  } finally {
    extracting.value = false
  }
}

async function analyse(kind: 'outline' | 'schema' | 'split'): Promise<void> {
  if (!client) {
    return
  }

  analysing.value = true
  analysisError.value = null

  try {
    if (kind === 'outline') {
      integrationData(await client.POST('/parses/{parse}/outlines', path.value))
    } else if (kind === 'schema') {
      integrationData(await client.POST('/parses/{parse}/schemas', { ...path.value, body: {} as never }))
    } else {
      const named = types.value.split(',').map(name => name.trim()).filter(name => name !== '').map(name => ({ name }))

      integrationData(await client.POST('/parses/{parse}/splits', { ...path.value, body: { types: named } as never }))
    }

    await related()
  } catch (e) {
    analysisError.value = firstError(e) ?? t('tarmac.analyses.failed')
  } finally {
    analysing.value = false
  }
}

/** Put a proposed schema in the extraction form. */
function use(analysis: Analysis): void {
  form.schema = JSON.stringify((analysis.result as { schema?: unknown } | null)?.schema ?? {}, null, 2)
}

watch(id, () => void load(), { immediate: true })

onBeforeUnmount(() => {
  if (timer !== null) {
    clearTimeout(timer)
  }
})

useHead({ title: () => t('tarmac.parse.title') })
</script>

<template>
  <UDashboardPanel>
    <template #header>
      <UDashboardNavbar :title="t('tarmac.parse.title')">
        <template #leading>
          <UButton :to="parse ? `/tarmac/documents/${parse.document}` : '/tarmac/documents'" icon="i-lucide-arrow-left" color="neutral" variant="ghost" :aria-label="t('tarmac.back')" />
        </template>
      </UDashboardNavbar>
    </template>
    <template #body>
      <AtriumIntegrationScreen screen-key="tarmac.parse" :record="id">
        <div class="space-y-4" data-testid="tarmac-parse-page">
          <AtriumNoAccess v-if="status === 403" />
          <UEmpty v-else-if="status === 404" icon="i-lucide-file-x" :title="t('tarmac.parse.not_found')" :description="t('tarmac.parse.not_found_description')" data-testid="tarmac-parse-missing" />
          <UAlert v-else-if="error" color="error" :title="t('tarmac.parse.load_failed')" data-testid="tarmac-parse-load-failed" />
          <USkeleton v-else-if="pending && !parse" class="h-24" />
          <template v-else-if="parse">
            <p>
              <UBadge :color="statusColor(parse.status)" variant="subtle" :label="t(`tarmac.status.${parse.status}`)" data-testid="tarmac-parse-status" />
              <UBadge class="ms-2" color="neutral" variant="outline" :label="parse.parser" />
            </p>

            <UAlert v-if="parse.status === 'failed'" color="error" :title="t('tarmac.parse.failed')" :description="parse.failure ?? undefined" data-testid="tarmac-parse-failure" />
            <UAlert v-else-if="!isSettled(parse.status)" color="info" icon="i-lucide-loader" :title="t('tarmac.parse.working')" data-testid="tarmac-parse-working" />
            <template v-else>
              <p class="text-sm text-muted">{{ t('tarmac.parse.map_note') }}</p>

              <div v-for="page in pages" :key="page.page" class="grid gap-4 lg:grid-cols-2" :data-testid="`tarmac-page-${page.page}`">
                <div>
                  <h2 class="mb-2 font-medium">{{ t('tarmac.page', { page: page.page }) }}</h2>
                  <TarmacPageMap :blocks="page.blocks" :chosen="chosen" @pick="pick" />
                </div>
                <div class="space-y-2">
                  <h2 class="mb-2 font-medium">{{ t('tarmac.parse.blocks') }}</h2>
                  <UCard
                    v-for="block in page.blocks"
                    :key="block.reference"
                    :class="chosen.includes(block.reference) ? 'ring-2 ring-primary' : ''"
                    :data-testid="`tarmac-block-${block.reference}`"
                  >
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                      <UButton color="neutral" variant="subtle" size="xs" :label="block.reference" data-testid="tarmac-block-pick" @click="pick(block.reference)" />
                      <UBadge color="neutral" variant="outline" size="sm" :label="block.type" />
                      <span class="text-muted">{{ block.grounding === 'measured' ? t('tarmac.parse.measured') : t('tarmac.parse.estimated') }}</span>
                      <span v-if="block.confidence !== null" class="text-muted tabular-nums">{{ t('tarmac.parse.confidence', { percent: Math.round(block.confidence * 100) }) }}</span>
                    </div>
                    <pre class="mt-2 overflow-x-auto whitespace-pre-wrap text-sm">{{ block.text }}</pre>
                  </UCard>
                </div>
              </div>

              <h2 class="font-medium">{{ t('tarmac.extract.title') }}</h2>
              <UCard>
                <form class="space-y-3" data-testid="tarmac-extract-form" @submit.prevent="extract">
                  <UFormField :label="t('tarmac.extract.schema')" name="schema">
                    <UTextarea v-model="form.schema" :rows="8" class="w-full font-mono" data-testid="tarmac-extract-schema" />
                  </UFormField>
                  <UFormField :label="t('tarmac.extract.instructions')" name="instructions">
                    <UInput v-model="form.instructions" class="w-full" data-testid="tarmac-extract-instructions" />
                  </UFormField>
                  <div class="flex flex-wrap items-end gap-3">
                    <UFormField :label="t('tarmac.extract.first_page')" name="first_page">
                      <UInput v-model="form.firstPage" type="number" min="1" class="w-28" data-testid="tarmac-extract-first" />
                    </UFormField>
                    <UFormField :label="t('tarmac.extract.last_page')" name="last_page">
                      <UInput v-model="form.lastPage" type="number" min="1" class="w-28" data-testid="tarmac-extract-last" />
                    </UFormField>
                    <UButton type="submit" icon="i-lucide-list-checks" :loading="extracting" data-testid="tarmac-extract-submit">
                      {{ t('tarmac.extract.submit') }}
                    </UButton>
                    <UButton color="neutral" variant="subtle" icon="i-lucide-wand-sparkles" :loading="analysing" data-testid="tarmac-suggest-schema" @click="analyse('schema')">
                      {{ t('tarmac.extract.suggest') }}
                    </UButton>
                  </div>
                </form>
                <UAlert v-if="extractError" class="mt-3" color="error" :title="extractError" data-testid="tarmac-extract-failed" />
              </UCard>

              <h2 class="font-medium">{{ t('tarmac.extract.extractions') }}</h2>
              <p v-if="extractions.length === 0" class="text-sm text-muted" data-testid="tarmac-extractions-empty">{{ t('tarmac.extract.none') }}</p>
              <div v-else class="space-y-2" data-testid="tarmac-extractions">
                <UCard v-for="extraction in extractions" :key="extraction.id" :data-testid="`tarmac-extraction-${extraction.id}`">
                  <div class="flex flex-wrap items-center justify-between gap-3">
                    <p>
                      <UBadge :color="statusColor(extraction.status)" variant="subtle" size="sm" :label="t(`tarmac.status.${extraction.status}`)" />
                      <UBadge v-if="extraction.needs_review" class="ms-2" color="warning" variant="subtle" size="sm" :label="t('tarmac.extract.needs_review')" />
                    </p>
                    <UButton :to="`/tarmac/extractions/${extraction.id}`" color="neutral" variant="subtle" trailing-icon="i-lucide-arrow-right" data-testid="tarmac-extraction-open">
                      {{ t('tarmac.open') }}
                    </UButton>
                  </div>
                </UCard>
              </div>

              <h2 class="font-medium">{{ t('tarmac.analyses.title') }}</h2>
              <UCard>
                <div class="flex flex-wrap items-end gap-3">
                  <UButton color="neutral" variant="subtle" icon="i-lucide-list-tree" :loading="analysing" data-testid="tarmac-outline" @click="analyse('outline')">
                    {{ t('tarmac.analyses.outline') }}
                  </UButton>
                  <UFormField :label="t('tarmac.analyses.split_types')" name="types">
                    <UInput v-model="types" placeholder="invoice, packing_slip" class="w-72" data-testid="tarmac-split-types" />
                  </UFormField>
                  <UButton color="neutral" variant="subtle" icon="i-lucide-split" :loading="analysing" data-testid="tarmac-split" @click="analyse('split')">
                    {{ t('tarmac.analyses.split') }}
                  </UButton>
                </div>
                <UAlert v-if="analysisError" class="mt-3" color="error" :title="analysisError" data-testid="tarmac-analysis-failed" />
              </UCard>
              <p v-if="analyses.length === 0" class="text-sm text-muted" data-testid="tarmac-analyses-empty">{{ t('tarmac.analyses.none') }}</p>
              <div v-else class="space-y-2" data-testid="tarmac-analyses">
                <UCard v-for="analysis in analyses" :key="analysis.id" :data-testid="`tarmac-analysis-${analysis.id}`">
                  <div class="flex flex-wrap items-center justify-between gap-3">
                    <p>
                      <span class="font-medium">{{ t(`tarmac.analyses.kind.${analysis.kind}`) }}</span>
                      <UBadge class="ms-2" :color="statusColor(analysis.status)" variant="subtle" size="sm" :label="t(`tarmac.status.${analysis.status}`)" />
                      <UBadge v-if="analysis.needs_review" class="ms-2" color="warning" variant="subtle" size="sm" :label="t('tarmac.extract.needs_review')" />
                    </p>
                    <UButton v-if="analysis.kind === 'schema' && analysis.status === 'completed'" color="neutral" variant="subtle" size="sm" data-testid="tarmac-use-schema" @click="use(analysis)">
                      {{ t('tarmac.extract.use') }}
                    </UButton>
                  </div>
                  <p v-if="analysis.failure" class="mt-2 text-sm text-error">{{ analysis.failure }}</p>
                  <pre v-else-if="analysis.result" class="mt-2 max-h-80 overflow-auto text-sm">{{ JSON.stringify(analysis.result, null, 2) }}</pre>
                </UCard>
              </div>
            </template>
          </template>
        </div>
      </AtriumIntegrationScreen>
    </template>
  </UDashboardPanel>
</template>
