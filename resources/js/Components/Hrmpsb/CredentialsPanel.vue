<template>
  <section class="flex min-h-0 min-w-0 flex-col rounded-xl border border-gray-200 bg-white">
    <header class="border-b border-gray-200 px-4 py-3">
      <h2 class="text-base font-semibold text-gray-900">{{ title }}</h2>
      <p v-if="subtitle" class="font-mono text-xs text-gray-500">{{ subtitle }}</p>
      <div class="mt-3 inline-flex flex-wrap gap-1 rounded-lg bg-gray-100 p-1">
        <button v-for="t in [...tabs, ...extraTabs]" :key="t.key" type="button" :aria-pressed="tab === t.key" @click="tab = t.key"
          class="rounded-md px-3 py-1 text-sm font-medium"
          :class="tab === t.key ? 'bg-white text-gray-900 shadow-xs' : 'text-gray-600 hover:text-gray-900'">
          {{ t.label }}
        </button>
      </div>
    </header>

    <div ref="body" class="min-h-0 flex-1 space-y-4 overflow-y-auto p-4 text-sm">
      <slot v-if="extraTabs.some((t) => t.key === tab)" name="extra" />
      <p v-else-if="error" role="alert" class="text-red-600">{{ error }}</p>
      <p v-else-if="!applicant" role="status" class="text-gray-500">Loading credentials…</p>
      <template v-else>
        <div v-if="tab !== 'documents'" class="rounded-md border border-gray-200 bg-gray-50 p-3">
          <p class="text-xs font-medium text-gray-500">Required for this position</p>
          <p class="mt-0.5 text-gray-900">{{ vacancy?.[`${tab}_req`] || 'Not specified' }}</p>
        </div>

        <template v-if="tab === 'education'">
          <article v-for="(e, i) in applicant.education" :key="i" class="border-b border-gray-100 pb-3 last:border-0">
            <p class="font-medium text-gray-900">{{ e.degree_course || e.level }}</p>
            <p class="text-gray-600">{{ e.school_name }}</p>
            <p class="text-xs text-gray-500">
              {{ [e.level, [e.period_from, e.period_to].filter(Boolean).join(' – '), e.year_graduated && `Graduated ${e.year_graduated}`, e.honors].filter(Boolean).join(' · ') }}
            </p>
          </article>
          <p v-if="!applicant.education.length" class="text-gray-500">No education recorded.</p>
        </template>

        <template v-else-if="tab === 'experience'">
          <article v-for="(w, i) in applicant.experience" :key="i" class="border-b border-gray-100 pb-3 last:border-0">
            <p class="font-medium text-gray-900">{{ w.position_title }}</p>
            <p class="text-gray-600">{{ w.department_agency }}</p>
            <p class="text-xs text-gray-500">
              {{ [formatDateRange(w.date_from, w.is_present ? null : w.date_to, w.is_present), w.appointment_status, w.government_service && 'Government service'].filter(Boolean).join(' · ') }}
            </p>
          </article>
          <p v-if="!applicant.experience.length" class="text-gray-500">No work experience recorded.</p>
        </template>

        <template v-else-if="tab === 'training'">
          <p v-if="applicant.trainings.length" class="text-xs font-medium text-gray-600">
            {{ applicant.trainings.length }} training(s), {{ applicant.trainings.reduce((sum, t) => sum + (Number(t.hours) || 0), 0) }} hours in total
          </p>
          <article v-for="(t, i) in applicant.trainings" :key="i" class="border-b border-gray-100 pb-3 last:border-0">
            <p class="font-medium text-gray-900">{{ t.title }}</p>
            <p class="text-xs text-gray-500">
              {{ [formatDateRange(t.date_from, t.date_to), t.hours && `${t.hours} hrs`, t.ld_type, t.conducted_by].filter(Boolean).join(' · ') }}
            </p>
          </article>
          <p v-if="!applicant.trainings.length" class="text-gray-500">No trainings recorded.</p>
        </template>

        <p v-else-if="tab === 'eligibility'" class="text-gray-900">{{ applicant.eligibility || 'Not specified' }}</p>

        <template v-else>
          <div v-for="doc in documents" :key="doc.key" class="flex flex-wrap items-start gap-3 border-b border-gray-100 pb-3 last:border-0">
            <div class="min-w-40 flex-1">
              <p class="font-medium text-gray-900">{{ doc.label }}</p>
              <BaseButton variant="secondary" size="sm" class="mt-1" :disabled="!doc.url" @click="documentViewer.open(doc.url, doc.label)">
                {{ doc.url ? 'View' : doc.uploaded ? 'Hidden until unmasking' : 'Not uploaded' }}
              </BaseButton>
            </div>
            <slot name="document" :doc="doc" />
          </div>
        </template>
      </template>
    </div>
  </section>
</template>

<script setup>
import { nextTick, ref, watch } from 'vue'
import BaseButton from '@/Components/UI/BaseButton.vue'
import { useDocumentViewer } from '@/composables/useDocumentViewer'
import { formatDateRange } from '@/utils/dates'

const props = defineProps({
  title: { type: String, required: true },
  subtitle: { type: String, default: '' },
  // { education, experience, trainings, eligibility }; null while loading.
  applicant: { type: Object, default: null },
  vacancy: { type: Object, default: null },
  documents: { type: Array, default: () => [] }, // { key, label, url, uploaded }
  extraTabs: { type: Array, default: () => [] },
  error: { type: String, default: '' },
})

const documentViewer = useDocumentViewer()
const tabs = [
  { key: 'education', label: 'Education' },
  { key: 'experience', label: 'Experience' },
  { key: 'training', label: 'Training' },
  { key: 'eligibility', label: 'Eligibility' },
  { key: 'documents', label: 'Documents' },
]
const tab = ref('education')
const body = ref(null)

const toTop = () => nextTick(() => { if (body.value) body.value.scrollTop = 0 })
// Another applicant starts from the first tab.
watch(() => `${props.title}|${props.subtitle}`, () => { tab.value = 'education'; toTop() })
watch(tab, toTop)
</script>
