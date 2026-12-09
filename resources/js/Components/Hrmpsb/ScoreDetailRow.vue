<template>
  <div class="p-3 rounded-lg border bg-white/50"
    :class="[
      isCurrent ? 'border-primary bg-primary/5' : 'border-gray-200',
    ]">
    <div class="flex items-start justify-between gap-3 mb-2">
      <div class="flex items-center gap-2 min-w-0">
        <span class="w-2.5 h-2.5 rounded-full flex-shrink-0"
          :class="dotClass"></span>
        <span class="text-xs font-semibold uppercase tracking-wider text-gray-600">{{ stage.label }}</span>
        <span v-if="isCurrent" class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-semibold bg-primary text-white">
          Current
        </span>
      </div>

      <!-- Overall status badge -->
      <span v-if="overallStatus" class="flex-shrink-0 inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold"
        :class="statusClass">
        {{ overallStatus }}
      </span>
    </div>

    <!-- Stage-specific details -->
    <template v-if="data">
      <!-- QS Evaluation -->
      <div v-if="stage.key === 'qs'" class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
        <CriterionBadge label="Education" :met="data.my_evaluation?.education_meets" />
        <CriterionBadge label="Experience" :met="data.my_evaluation?.experience_meets" />
        <CriterionBadge label="Training" :met="data.my_evaluation?.training_meets" />
        <CriterionBadge label="Eligibility" :met="data.my_evaluation?.eligibility_meets" />
      </div>

      <div v-if="data.my_evaluation?.remarks" class="mt-2 text-xs text-gray-600 bg-gray-50 rounded p-2">
        <span class="font-semibold text-gray-500">Remarks:</span> {{ data.my_evaluation.remarks }}
      </div>

      <div v-if="data.all_evaluations?.length" class="mt-2 text-xs text-gray-500">
        <span class="font-semibold">{{ data.summary?.qualified_count }}/{{ data.summary?.total_count }} evaluators qualified</span>
      </div>

      <!-- TWE -->
      <div v-else-if="stage.key === 'twe'" class="flex items-center justify-between">
        <div v-if="data.result" class="flex items-center gap-3">
          <span :class="data.result.passed ? 'text-green-600' : 'text-red-600'" class="text-lg font-bold">
            {{ data.result.percentage }}%
          </span>
          <span class="text-xs text-gray-500">{{ data.result.raw_score }}/{{ data.result.max_score }}</span>
          <span :class="data.result.passed ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'" class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold">
            {{ data.result.passed ? 'PASSED' : 'FAILED' }}
          </span>
        </div>
        <span v-else class="text-xs text-gray-500">Not yet encoded</span>
      </div>

      <!-- CBWE -->
      <div v-else-if="stage.key === 'cbwe'" class="space-y-2">
        <div v-if="data.my_rating?.competency_scores" class="grid grid-cols-2 sm:grid-cols-4 gap-2">
          <template v-for="(score, key) in data.my_rating.competency_scores" :key="key">
            <div class="flex items-center justify-between px-2 py-1.5 bg-gray-50 rounded text-xs">
              <span class="text-gray-600 truncate">{{ formatCompetencyKey(key) }}</span>
              <span class="inline-flex items-center justify-center w-7 h-7 rounded-full text-xs font-bold"
                :class="scoreClass(score)">{{ score }}</span>
            </div>
          </template>
        </div>
        <div class="flex items-center gap-3 text-sm">
          <span class="text-gray-500">Average:</span>
          <span class="font-bold text-violet-600">{{ data.my_rating.average_score ?? data.average_score }}</span>
        </div>
      </div>

      <!-- BEI -->
      <div v-else-if="stage.key === 'bei'" class="space-y-2">
        <div v-if="data.my_rating?.competency_scores" class="grid grid-cols-2 sm:grid-cols-4 gap-2">
          <template v-for="(score, key) in data.my_rating.competency_scores" :key="key">
            <div class="flex items-center justify-between px-2 py-1.5 bg-gray-50 rounded text-xs">
              <span class="text-gray-600 truncate">{{ formatCompetencyKey(key) }}</span>
              <span class="inline-flex items-center justify-center w-7 h-7 rounded-full text-xs font-bold"
                :class="scoreClass(score)">{{ score }}</span>
            </div>
          </template>
        </div>
        <div class="flex items-center gap-3 text-sm">
          <span class="text-gray-500">Total Rating:</span>
          <span class="font-bold text-purple-600">{{ data.my_rating.total_rating ?? data.average_rating }}</span>
        </div>
      </div>

      <!-- EOPT -->
      <div v-else-if="stage.key === 'eopt'" class="flex items-center gap-2 flex-wrap">
        <template v-for="cat in eoptCategories" :key="cat">
          <div v-if="data.result?.[cat]" class="relative group">
            <BaseTooltip :text="eoptCategoryLabel(cat) + ': ' + eoptRatingLabel(data.result[cat])"><span class="inline-flex items-center justify-center w-6 h-6 rounded-full text-[10px] font-bold text-white" :class="eoptDotClass(data.result[cat])">
            </span></BaseTooltip>
          </div>
        </template>
      </div>

      <!-- Background -->
      <div v-else-if="stage.key === 'background'" class="space-y-1 text-sm">
        <div v-if="data.check" class="grid grid-cols-2 gap-2 text-xs">
          <CriterionBadge label="Employment" :met="data.check.employment_verified" />
          <CriterionBadge label="Education" :met="data.check.education_verified" />
          <CriterionBadge label="Character Ref" :met="data.check.character_ref_verified" />
          <CriterionBadge label="NBI Clearance" :met="data.check.nbi_clearance" />
        </div>
        <p v-if="data.check?.remarks" class="text-xs text-gray-600 bg-gray-50 rounded p-2">
          <span class="font-semibold text-gray-500">Remarks:</span> {{ data.check.remarks }}
        </div>
        <p v-if="data.report" class="text-xs text-green-600 flex items-center gap-1">
          <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
          </svg>
          Investigation Report Submitted by {{ data.report.investigator }}
        </div>
      </div>

      <!-- Deliberation -->
      <div v-else-if="stage.key === 'deliberation'" class="space-y-1 text-sm">
        <p v-if="data.result">
          <span class="font-semibold">Action:</span>
          <span :class="data.result.action === 'endorsed' ? 'text-green-600' : 'text-red-600'" class="ml-1 font-bold capitalize">{{ data.result.action }}</span>
        </p>
        <p v-if="data.result?.rank" class="text-sm">
          <span class="font-semibold">Rank:</span> {{ data.result.rank }}
        </p>
        <p v-if="data.result?.remarks" class="text-xs text-gray-600">
          <span class="font-semibold text-gray-500">Remarks:</span> {{ data.result.remarks }}
        </p>
      </div>

      <!-- Appointing Authority -->
      <div v-else-if="stage.key === 'appointing-authority'" class="space-y-1 text-sm">
        <p v-if="data.decision">
          <span class="font-semibold">Decision:</span>
          <span :class="data.decision.action === 'appointed' ? 'text-green-600' : 'text-red-600'" class="ml-1 font-bold capitalize">{{ data.decision.action }}</span>
        </p>
        <p v-if="data.decision?.remarks" class="text-xs text-gray-600">
          <span class="font-semibold text-gray-500">Remarks:</span> {{ data.decision.remarks }}
        </p>
      </div>

    </template>

    <template v-else>
      <p class="text-xs text-gray-400 italic">No data available for this stage</p>
    </template>
  </div>
</template>

<script setup>
import BaseTooltip from '@/Components/UI/BaseTooltip.vue'
import { computed } from 'vue'
import CriterionBadge from './CriterionBadge.vue'

const props = defineProps({
  stage: { type: Object, required: true },
  data: { type: Object, default: null },
  isCurrent: { type: Boolean, default: false },
})

const eoptCategories = ['emotional_stability', 'extraversion', 'openness_to_experience', 'agreeableness', 'conscientiousness']

const overallStatus = computed(() => {
  if (!props.data) return null

  switch (props.stage.key) {
    case 'qs':
      return props.data.my_evaluation?.overall_qualified ? 'Qualified' : (props.data.my_evaluation?.overall_qualified === false ? 'Disqualified' : 'Pending')
    case 'twe':
      return props.data.result?.passed ? 'Passed' : (props.data.result?.passed === false ? 'Failed' : 'Pending')
    case 'cbwe':
      return props.data.my_rating?.average_score !== undefined ? 'Rated' : 'Pending'
    case 'bei':
      return props.data.my_rating?.total_rating !== undefined ? 'Rated' : 'Pending'
    case 'eopt':
      return props.data.completed ? 'Completed' : 'Pending'
    case 'background':
      return props.data.locked ? 'Locked' : 'In Progress'
    case 'deliberation':
      return props.data.result?.action ? props.data.result.action.charAt(0).toUpperCase() + props.data.result.action.slice(1) : 'Pending'
    case 'appointing-authority':
      return props.data.decision?.action ? props.data.decision.action.charAt(0).toUpperCase() + props.data.decision.action.slice(1) : 'Pending'
    default:
      return null
  }
})

const statusClass = computed(() => {
  if (!props.overallStatus) return 'bg-gray-100 text-gray-500'
  const status = props.overallStatus.toLowerCase()
  if (['qualified', 'passed', 'rated', 'completed', 'locked', 'endorsed', 'appointed'].includes(status)) {
    return 'bg-green-100 text-green-700'
  }
  if (['disqualified', 'failed', 'not_recommended', 'not_appointed'].includes(status)) {
    return 'bg-red-100 text-red-700'
  }
  return 'bg-amber-100 text-amber-700'
})

const dotClass = computed(() => {
  if (props.isCurrent) return 'bg-primary ring-2 ring-primary ring-offset-2'
  if (props.overallStatus) {
    const status = props.overallStatus.toLowerCase()
    if (['qualified', 'passed', 'rated', 'completed', 'locked', 'endorsed', 'appointed'].includes(status)) return 'bg-green-500'
    if (['disqualified', 'failed', 'not_recommended', 'not_appointed'].includes(status)) return 'bg-red-500'
    return 'bg-amber-400'
  }
  return 'bg-gray-300'
})

function formatCompetencyKey(key) {
  return key.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase())
}

function scoreClass(score) {
  if (score >= 4) return 'bg-green-100 text-green-800'
  if (score >= 3) return 'bg-blue-100 text-blue-800'
  return 'bg-amber-100 text-amber-800'
}

function eoptCategoryLabel(cat) {
  const map = {
    emotional_stability: 'Emotional Stability',
    extraversion: 'Extraversion',
    openness_to_experience: 'Openness',
    agreeableness: 'Agreeableness',
    conscientiousness: 'Conscientiousness',
  }
  return map[cat] ?? cat
}

function eoptRatingLabel(rating) {
  const map = {
    very_high: 'Very High',
    high: 'High',
    average: 'Average',
    low: 'Low',
    very_low: 'Very Low',
  }
  return map[rating] ?? rating
}

function eoptDotClass(rating) {
  return {
    very_high: 'bg-emerald-600',
    high: 'bg-green-500',
    average: 'bg-amber-400',
    low: 'bg-orange-500',
    very_low: 'bg-red-500',
  }[rating] ?? 'bg-gray-300'
}
</script>

