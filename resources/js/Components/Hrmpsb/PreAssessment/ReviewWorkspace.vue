<template>
  <div v-if="current" class="grid gap-4 lg:grid-cols-[220px_minmax(0,1fr)_300px] lg:h-[72vh]">

    <ApplicantList :model-value="current.id" @update:model-value="selectedId = $event" :items="items" :progress="tracksProgress" />

    <!-- Credentials beside the position's requirement -->
    <CredentialsPanel :title="current.applicant.full_name || '—'" :subtitle="current.applicant_no"
      :applicant="current.applicant" :vacancy="vacancy" :documents="documents">
      <template #document="{ doc }">
        <DocRemarkCell v-if="doc.assessed" class="w-56" :has-file="doc.uploaded" :readonly="!isSecretary"
          :status="draft[`${doc.key}_submitted`]" :remarks="draft[`${doc.key}_remarks`]"
          @update:status="(v) => set(`${doc.key}_submitted`, v)"
          @update:remarks="(v) => set(`${doc.key}_remarks`, v)" />
      </template>
    </CredentialsPanel>

    <!-- Assessment: stays in view while the credentials scroll -->
    <aside class="flex min-h-0 flex-col rounded-xl border border-gray-200 bg-white">
      <div class="min-h-0 flex-1 space-y-5 overflow-y-auto p-4">
        <fieldset v-if="isMember" class="space-y-3">
          <legend class="text-sm font-semibold text-gray-900">Your assessment</legend>
          <label v-for="f in memberFields" :key="f.key" class="block text-xs font-medium text-gray-600">
            {{ f.label }}
            <BaseSelect size="sm" :model-value="asOption(mine[f.key])" @update:model-value="$emit('set-member', current.id, f.key, fromOption($event))">
              <option value="">— Select —</option>
              <option value="true">Meets</option>
              <option value="false">Does Not Meet</option>
            </BaseSelect>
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
              <BaseSelect size="sm" v-if="f.yes" :model-value="asOption(draft[f.key])" @update:model-value="set(f.key, fromOption($event))">
                <option value="">— Select —</option>
                <option value="true">{{ f.yes }}</option>
                <option value="false">{{ f.no }}</option>
              </BaseSelect>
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
import BaseSelect from '@/Components/UI/BaseSelect.vue'
import { computed, ref } from 'vue'
import ApplicantList from '@/Components/Hrmpsb/ApplicantList.vue'
import CredentialsPanel from '@/Components/Hrmpsb/CredentialsPanel.vue'
import BaseButton from '@/Components/UI/BaseButton.vue'
import DocRemarkCell from '@/Components/Hrmpsb/PreAssessment/DocRemarkCell.vue'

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

const emit = defineEmits(['set', 'set-member'])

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

const index = computed(() => Math.max(0, props.rows.findIndex((r) => r.id === selectedId.value)))
const current = computed(() => props.rows[index.value] ?? null)
const isLast = computed(() => index.value >= props.rows.length - 1)
const draft = computed(() => props.drafts[current.value?.id] ?? {})
const mine = computed(() => props.memberDrafts[current.value?.id] ?? {})
const error = computed(() => props.errors[current.value?.id])
const documents = computed(() => [
  { key: 'pds', label: 'Personal Data Sheet', assessed: true },
  { key: 'app_letter', label: 'Application Letter', assessed: false },
  { key: 'ipcr', label: 'IPCR', assessed: true },
  { key: 'tor', label: 'Transcript of Records', assessed: true },
  { key: 'coe', label: 'Certificate of Eligibility', assessed: true },
].map((d) => ({
  ...d,
  url: current.value.applicant.document_urls?.[d.key] ?? null,
  uploaded: !!(current.value.applicant.documents?.[d.key] ?? current.value.applicant.document_urls?.[d.key]),
})))

const tracksProgress = computed(() => props.isMember || props.isSecretary)
const isDone = (row) =>
  (!props.isMember || row.qs_evaluations.some((e) => e.evaluator_id === props.currentUserId)) &&
  (!props.isSecretary || !!row.pre_assessment)
const isDirty = (id) => !!(props.drafts[id]?.dirty || props.memberDrafts[id]?.dirty)
const items = computed(() => props.rows.map((row) => ({
  id: row.id, title: row.applicant.full_name || '—', subtitle: row.applicant_no, done: isDone(row), dirty: isDirty(row.id),
})))

const asOption = (value) => (value === true ? 'true' : value === false ? 'false' : '')
const fromOption = (value) => (value === '' ? null : value === 'true')
const set = (key, value) => emit('set', current.value.id, key, value)

async function saveAndNext() {
  const from = index.value
  selectedId.value = current.value.id
  if (!(await props.save(current.value.id))) return
  // Stay put if the reviewer moved elsewhere while it was saving.
  if (index.value === from && !isLast.value) {
    selectedId.value = props.rows[from + 1].id
  }
}
</script>
