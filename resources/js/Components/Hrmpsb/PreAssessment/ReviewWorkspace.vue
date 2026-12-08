<template>
  <div v-if="current" class="grid gap-4 lg:grid-cols-[220px_minmax(0,1fr)_300px] lg:h-[72vh]">

    <!-- Applicants -->
    <nav aria-label="Applicants" class="flex min-h-0 flex-col rounded-xl border border-gray-200 bg-white">
      <p class="border-b border-gray-200 px-3 py-2 text-xs font-medium text-gray-600">
        {{ tracksProgress ? `${doneCount} of ${rows.length} done` : `${rows.length} applicant${rows.length !== 1 ? 's' : ''}` }}
      </p>
      <ul class="max-h-48 overflow-y-auto p-1 lg:max-h-none lg:flex-1">
        <li v-for="row in rows" :key="row.id">
          <button type="button" :aria-current="row.id === current.id ? 'true' : undefined" @click="selectedId = row.id"
            class="flex w-full items-start gap-2 rounded-md px-2 py-2 text-left"
            :class="row.id === current.id ? 'bg-gray-100' : 'hover:bg-gray-50'">
            <span v-if="tracksProgress" class="mt-1 h-2 w-2 flex-shrink-0 rounded-full"
              :class="isDone(row) ? 'bg-green-600' : 'bg-gray-300'">
              <span class="sr-only">{{ isDone(row) ? 'Done' : 'Pending' }}</span>
            </span>
            <span class="min-w-0">
              <span class="block truncate text-sm font-medium text-gray-900">{{ row.applicant.full_name || '—' }}</span>
              <span class="block truncate font-mono text-[11px] text-gray-500">{{ row.applicant_no }}</span>
              <span v-if="isDirty(row.id)" class="text-[11px] font-medium text-amber-700">Unsaved</span>
            </span>
          </button>
        </li>
      </ul>
    </nav>

    <!-- Credentials beside the position's requirement -->
    <section class="flex min-h-0 min-w-0 flex-col rounded-xl border border-gray-200 bg-white">
      <header class="border-b border-gray-200 px-4 py-3">
        <h2 class="text-base font-semibold text-gray-900">{{ current.applicant.full_name || '—' }}</h2>
        <p class="font-mono text-xs text-gray-500">{{ current.applicant_no }}</p>
        <div class="mt-3 inline-flex flex-wrap gap-1 rounded-lg bg-gray-100 p-1">
          <button v-for="t in tabs" :key="t.key" type="button" :aria-pressed="tab === t.key" @click="tab = t.key"
            class="rounded-md px-3 py-1 text-sm font-medium"
            :class="tab === t.key ? 'bg-white text-gray-900 shadow-xs' : 'text-gray-600 hover:text-gray-900'">
            {{ t.label }}
          </button>
        </div>
      </header>

      <div ref="body" class="min-h-0 flex-1 space-y-4 overflow-y-auto p-4 text-sm">
        <div v-if="requirement !== undefined" class="rounded-md border border-gray-200 bg-gray-50 p-3">
          <p class="text-xs font-medium text-gray-500">Required for this position</p>
          <p class="mt-0.5 text-gray-900">{{ requirement || 'Not specified' }}</p>
        </div>

        <template v-if="tab === 'education'">
          <article v-for="(e, i) in current.applicant.education" :key="i" class="border-b border-gray-100 pb-3 last:border-0">
            <p class="font-medium text-gray-900">{{ e.degree_course || e.level }}</p>
            <p class="text-gray-600">{{ e.school_name }}</p>
            <p class="text-xs text-gray-500">
              {{ [e.level, [e.period_from, e.period_to].filter(Boolean).join(' – '), e.year_graduated && `Graduated ${e.year_graduated}`, e.honors].filter(Boolean).join(' · ') }}
            </p>
          </article>
          <p v-if="!current.applicant.education.length" class="text-gray-500">No education recorded.</p>
        </template>

        <template v-else-if="tab === 'experience'">
          <article v-for="(w, i) in current.applicant.experience" :key="i" class="border-b border-gray-100 pb-3 last:border-0">
            <p class="font-medium text-gray-900">{{ w.position_title }}</p>
            <p class="text-gray-600">{{ w.department_agency }}</p>
            <p class="text-xs text-gray-500">
              {{ [formatDateRange(w.date_from, w.is_present ? null : w.date_to, w.is_present), w.appointment_status, w.government_service && 'Government service'].filter(Boolean).join(' · ') }}
            </p>
          </article>
          <p v-if="!current.applicant.experience.length" class="text-gray-500">No work experience recorded.</p>
        </template>

        <template v-else-if="tab === 'training'">
          <p v-if="current.applicant.trainings.length" class="text-xs font-medium text-gray-600">
            {{ current.applicant.trainings.length }} training(s), {{ trainingHours }} hours in total
          </p>
          <article v-for="(t, i) in current.applicant.trainings" :key="i" class="border-b border-gray-100 pb-3 last:border-0">
            <p class="font-medium text-gray-900">{{ t.title }}</p>
            <p class="text-xs text-gray-500">
              {{ [formatDateRange(t.date_from, t.date_to), t.hours && `${t.hours} hrs`, t.ld_type, t.conducted_by].filter(Boolean).join(' · ') }}
            </p>
          </article>
          <p v-if="!current.applicant.trainings.length" class="text-gray-500">No trainings recorded.</p>
        </template>

        <p v-else-if="tab === 'eligibility'" class="text-gray-900">{{ current.applicant.eligibility || 'Not specified' }}</p>

        <template v-else>
          <div v-for="doc in documents" :key="doc.key" class="flex flex-wrap items-start gap-3 border-b border-gray-100 pb-3 last:border-0">
            <div class="min-w-40 flex-1">
              <p class="font-medium text-gray-900">{{ doc.label }}</p>
              <BaseButton variant="secondary" size="sm" class="mt-1" :disabled="!current.applicant.document_urls?.[doc.key]"
                @click="$emit('view', current.applicant.document_urls[doc.key], doc.label)">
                {{ current.applicant.document_urls?.[doc.key] ? 'View' : 'Not uploaded' }}
              </BaseButton>
            </div>
            <DocRemarkCell v-if="doc.assessed" class="w-56"
              :has-file="!!current.applicant.document_urls?.[doc.key]" :readonly="!isSecretary"
              :status="draft[`${doc.key}_submitted`]" :remarks="draft[`${doc.key}_remarks`]"
              @update:status="(v) => set(`${doc.key}_submitted`, v)"
              @update:remarks="(v) => set(`${doc.key}_remarks`, v)" />
          </div>
        </template>
      </div>
    </section>

    <!-- Assessment: stays in view while the credentials scroll -->
    <aside class="flex min-h-0 flex-col rounded-xl border border-gray-200 bg-white">
      <div class="min-h-0 flex-1 space-y-5 overflow-y-auto p-4">
        <fieldset v-if="isMember" class="space-y-3">
          <legend class="text-sm font-semibold text-gray-900">Your assessment</legend>
          <label v-for="f in memberFields" :key="f.key" class="block text-xs font-medium text-gray-600">
            {{ f.label }}
            <select :value="asOption(mine[f.key])" @change="$emit('set-member', current.id, f.key, fromOption($event))" :class="field">
              <option value="">— Select —</option>
              <option value="true">Meets</option>
              <option value="false">Does Not Meet</option>
            </select>
          </label>
          <label class="block text-xs font-medium text-gray-600">
            Your remarks
            <textarea :value="mine.remarks" rows="2" :class="field" @input="$emit('set-member', current.id, 'remarks', $event.target.value)"></textarea>
          </label>
        </fieldset>

        <fieldset v-if="isSecretary" class="space-y-3">
          <legend class="text-sm font-semibold text-gray-900">Secretariat / HRD</legend>
          <template v-for="f in secretaryFields" :key="f.key">
            <label class="block text-xs font-medium text-gray-600">
              {{ f.label }}
              <select v-if="f.yes" :value="asOption(draft[f.key])" :class="field" @change="set(f.key, fromOption($event))">
                <option value="">— Select —</option>
                <option value="true">{{ f.yes }}</option>
                <option value="false">{{ f.no }}</option>
              </select>
              <textarea v-else :value="draft[f.key]" rows="2" :class="field" @input="set(f.key, $event.target.value)"></textarea>
            </label>
          </template>
        </fieldset>

        <p v-if="!isMember && !isSecretary" class="text-sm text-gray-500">You can view this applicant but not assess them.</p>
      </div>

      <div v-if="isMember || isSecretary" class="border-t border-gray-200 p-3">
        <p v-if="error" role="alert" class="mb-2 text-xs text-red-600">{{ error }}</p>
        <BaseButton block :loading="busy" :disabled="!isDirty(current.id)" @click="saveAndNext">
          {{ isLast ? 'Save' : 'Save & next' }}
        </BaseButton>
      </div>
    </aside>
  </div>

  <p v-else class="rounded-xl border border-gray-200 bg-white py-16 text-center text-sm text-gray-500">
    No applicants found for this position.
  </p>
</template>

<script setup>
import { computed, nextTick, ref, watch } from 'vue'
import BaseButton from '@/Components/UI/BaseButton.vue'
import DocRemarkCell from '@/Components/Hrmpsb/PreAssessment/DocRemarkCell.vue'
import { formatDateRange } from '@/utils/dates'

const props = defineProps({
  rows: { type: Array, required: true },
  vacancy: { type: Object, default: null },
  drafts: { type: Object, required: true },
  memberDrafts: { type: Object, required: true },
  isSecretary: { type: Boolean, default: false },
  currentUserId: { type: Number, default: null },
  isMember: { type: Boolean, default: false },
  busy: { type: Boolean, default: false },
  errors: { type: Object, default: () => ({}) },
  // Resolves true when everything unsaved for the applicant was saved.
  save: { type: Function, required: true },
})

const emit = defineEmits(['set', 'set-member', 'view'])

const tabs = [
  { key: 'education', label: 'Education' },
  { key: 'experience', label: 'Experience' },
  { key: 'training', label: 'Training' },
  { key: 'eligibility', label: 'Eligibility' },
  { key: 'documents', label: 'Documents' },
]
const documents = [
  { key: 'pds', label: 'Personal Data Sheet', assessed: true },
  { key: 'app_letter', label: 'Application Letter', assessed: false },
  { key: 'ipcr', label: 'IPCR', assessed: true },
  { key: 'tor', label: 'Transcript of Records', assessed: true },
  { key: 'coe', label: 'Certificate of Eligibility', assessed: true },
]
const memberFields = [
  { key: 'education_meets', label: 'Education' },
  { key: 'experience_meets', label: 'Experience' },
  { key: 'training_meets', label: 'Training' },
  { key: 'eligibility_meets', label: 'Eligibility' },
]
const secretaryFields = [
  { key: 'requirements_complete', label: 'Requirements submitted', yes: 'Complete', no: 'Incomplete' },
  { key: 'requirements_remarks', label: 'Requirements remarks (required if incomplete)' },
  { key: 'secretariat_remarks', label: 'Secretariat remarks' },
  { key: 'license_remarks', label: 'License / registration' },
  { key: 'hrd_assessment', label: 'HRD assessment on QS', yes: 'Qualified', no: 'Not Qualified' },
  { key: 'hrd_remarks', label: 'HRD remarks' },
  { key: 'consensus', label: 'Board consensus', yes: 'Qualified', no: 'Not Qualified' },
]
const field = 'mt-1 w-full rounded-md border border-gray-200 bg-white px-2 py-1.5 text-sm text-gray-900'

const selectedId = ref(null)
const tab = ref('education')
const body = ref(null)

const index = computed(() => Math.max(0, props.rows.findIndex((r) => r.id === selectedId.value)))
const current = computed(() => props.rows[index.value] ?? null)
const isLast = computed(() => index.value >= props.rows.length - 1)
const draft = computed(() => props.drafts[current.value?.id] ?? {})
const mine = computed(() => props.memberDrafts[current.value?.id] ?? {})
const error = computed(() => props.errors[current.value?.id])
const requirement = computed(() => (tab.value === 'documents' ? undefined : (props.vacancy?.[`${tab.value}_req`] ?? null)))
const trainingHours = computed(() => current.value.applicant.trainings.reduce((sum, t) => sum + (Number(t.hours) || 0), 0))

const tracksProgress = computed(() => props.isMember || props.isSecretary)
const isDone = (row) =>
  (!props.isMember || row.qs_evaluations.some((e) => e.evaluator_id === props.currentUserId)) &&
  (!props.isSecretary || !!row.pre_assessment)
const doneCount = computed(() => props.rows.filter(isDone).length)
const isDirty = (id) => !!(props.drafts[id]?.dirty || props.memberDrafts[id]?.dirty)

const asOption = (value) => (value === true ? 'true' : value === false ? 'false' : '')
const fromOption = (event) => (event.target.value === '' ? null : event.target.value === 'true')
const set = (key, value) => emit('set', current.value.id, key, value)

// Another applicant or tab starts at the top.
watch([() => current.value?.id, tab], () => nextTick(() => { if (body.value) body.value.scrollTop = 0 }))

async function saveAndNext() {
  const from = index.value
  selectedId.value = current.value.id
  if (!(await props.save(current.value.id))) return
  // Stay put if the reviewer moved elsewhere while it was saving.
  if (index.value === from && !isLast.value) {
    selectedId.value = props.rows[from + 1].id
    tab.value = 'education'
  }
}
</script>
