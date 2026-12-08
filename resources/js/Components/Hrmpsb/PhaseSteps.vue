<template>
  <div v-if="steps.length" class="mt-4 rounded-lg border border-gray-200 p-3">
    <p class="text-xs font-medium text-gray-500">Steps in this phase</p>
    <ol class="mt-2 flex flex-col gap-2 sm:flex-row sm:items-stretch">
      <li v-for="(step, i) in steps" :key="step.text" :aria-current="i === current ? 'step' : undefined"
        class="flex flex-1 items-start gap-2 rounded-md border p-2"
        :class="i === current ? 'border-primary bg-primary/5' : 'border-gray-200'">
        <span class="flex h-5 w-5 flex-shrink-0 items-center justify-center rounded-full text-[11px] font-semibold"
          :class="step.done ? 'bg-green-700 text-white' : i === current ? 'bg-primary text-white' : 'bg-gray-100 text-gray-600'">
          {{ step.done ? '✓' : i + 1 }}
        </span>
        <span class="min-w-0">
          <span class="block text-sm font-medium text-gray-900">{{ step.text }}</span>
          <span class="block text-xs text-gray-500">{{ step.who }}<span v-if="step.done" class="sr-only">, done</span></span>
        </span>
      </li>
    </ol>
    <p v-if="nextAction" role="status" class="mt-2 text-sm" :class="nextAction.mine ? 'font-semibold text-amber-800' : 'text-gray-600'">
      {{ nextAction.mine ? 'Your next step:' : 'Status:' }} {{ nextAction.text }}
    </p>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  stage: { type: String, required: true },
  flags: { type: Object, default: null }, // from /api/hrmpsb/pipeline-stages
})

const STAFF = 'Secretariat / HR Chief'
const BOARD = 'Board members'

// [what, who, flag that shows it is done]
const PHASES = {
  'pre-assessment': [['Check documents and requirements', STAFF, 'pre_assessment_exists'], ['Record your assessment', BOARD, 'qs_locked']],
  qs: [['Evaluate every applicant first', STAFF, 'qs_exists'], ['Evaluate each applicant', BOARD, 'qs_locked'], ['Lock the QS list', STAFF, 'qs_locked']],
  twe: [['Schedule the exam', STAFF, 'twe_scheduled'], ['Encode the results', STAFF, 'twe_exists']],
  cbwe: [['Rate each applicant', BOARD, 'cbwe_locked'], ['Lock the ratings', STAFF, 'cbwe_locked']],
  bei: [['Schedule the interviews', STAFF, 'bei_scheduled'], ['Rate each interview', BOARD, 'bei_locked'], ['Lock the ratings', STAFF, 'bei_locked']],
  eopt: [['Encode the results', STAFF, 'eopt_exists']],
  background: [['Record the background checks', STAFF, 'background_check_exists'], ['Lock the checks', STAFF, 'background_check_locked']],
  deliberation: [['Deliberate and lock', 'HRMPSB', 'deliberation_exists'], ['Decide the appointment', 'Appointing Authority', 'appointing_authority_exists']],
}

const steps = computed(() => (PHASES[props.stage] ?? []).map(([text, who, flag]) => ({ text, who, done: !!props.flags?.[flag] })))
const nextAction = computed(() => props.flags?.next_action ?? null)

// The first unfinished step; the server saying it is time to lock moves it to the lock step.
const current = computed(() => {
  const first = steps.value.findIndex((s) => !s.done)
  if (first >= 0 && nextAction.value?.mine && nextAction.value.text.startsWith('Lock ')) {
    const lock = steps.value.findIndex((s) => s.text.startsWith('Lock '))
    if (lock >= 0) return lock
  }
  return first
})
</script>
