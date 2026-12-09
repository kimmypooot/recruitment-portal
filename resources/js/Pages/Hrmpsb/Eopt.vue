<template>
  <HrmpsbLayout title="EOPT Assessment" :vacancyId="props.vacancyId">
    <div class="space-y-6 pb-20 sm:pb-6">

      <!-- Vacancy Banner -->
      <VacancyBanner
        :vacancy="vacancy"
        :stage="6"
        stageLabel="Ethics-Oriented Personality Test (EOPT)"
        stageKey="eopt"
        :loading="loading"
      />

      <!-- Legend -->
      <div class="flex flex-wrap items-center gap-4 px-5 py-3 bg-white rounded-xl border border-gray-200 shadow-xs text-xs">
        <span class="font-semibold text-gray-500 uppercase tracking-wider">Rating Legend</span>
        <span v-for="r in ratingLevels" :key="r" class="inline-flex items-center gap-1.5">
          <span class="inline-block w-3 h-3 rounded-full" :class="ratingDotClass(r)"></span>
          <span class="text-gray-600">{{ ratingLabels[r] }}</span>
        </span>
      </div>

      <!-- EOPT Table -->
      <div class="bg-white rounded-xl shadow-xs border border-gray-200 overflow-clip">
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
          <h2 class="font-semibold text-gray-800">Ethics-Oriented Personality Test</h2>
          <span v-if="isSecretariat" class="text-xs text-gray-500">You are rating based on CSC CO results</span>
        </div>

        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-4 py-3 text-left font-medium text-gray-600">Applicant</th>
                <th v-for="cat in categories" :key="cat"
                  class="px-3 py-3 text-center font-medium text-gray-600 text-xs">
                  {{ categoryLabel(cat) }}
                </th>
                <th class="px-3 py-3 text-center font-medium text-gray-600">Remarks</th>
                <th v-if="isSecretariat" class="px-3 py-3 text-center font-medium text-gray-600">Action</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <tr v-if="loading">
                <td :colspan="isSecretariat ? 8 : 7" class="px-4 py-8 text-center text-gray-500">Loading</td>
              </tr>
              <tr v-else-if="applications.length === 0">
                <td :colspan="isSecretariat ? 8 : 7" class="px-4 py-8 text-center text-gray-500">No applicants for EOPT.</td>
              </tr>
              <tr v-for="app in applications" :key="app.id"
                :class="dirty(app.id) ? 'bg-amber-50/50' : 'hover:bg-gray-50'">
                <td class="px-4 py-3">
                  <span class="font-mono text-indigo-700 font-semibold cursor-pointer hover:underline" @click="openDrawer(app)">{{ app.token }}</span>
                  <span v-if="app.name" class="ml-1 text-xs text-gray-500">({{ app.name }})</span>
                </td>

                <!-- Secretary: dropdown per category -->
                <template v-if="isSecretariat">
                  <td v-for="cat in categories" :key="cat" class="px-3 py-3 text-center align-top">
                    <select
                      v-model="ratings[app.id][cat]"
                      @change="markDirty(app.id)"
                      class="text-xs border rounded px-2 py-1.5 w-full max-w-[130px] focus:ring-1 focus:ring-indigo-400 focus:outline-none"
                      :class="ratingColorClass(ratings[app.id][cat])"
                    >
                      <option value="" disabled>— Select —</option>
                      <option v-for="r in ratingLevels" :key="r" :value="r">
                        {{ ratingLabels[r] }}
                      </option>
                    </select>
                    <p v-if="ratings[app.id][cat]" class="text-[10px] text-gray-500 leading-tight mt-1 max-w-[130px] mx-auto">
                      {{ definition(cat, ratings[app.id][cat]) }}
                    </p>
                  </td>
                </template>

                <!-- Member: read-only colored badges with label -->
                <template v-else>
                  <td v-for="cat in categories" :key="cat" class="px-3 py-3 text-center align-top">
                    <div v-if="app.eopt" class="inline-flex flex-col items-center gap-0.5">
                      <div class="inline-flex items-center gap-1.5">
                        <span class="inline-block w-2.5 h-2.5 rounded-full" :class="ratingDotClass(app.eopt[cat])"></span>
                        <span class="text-[11px] font-medium text-gray-600">{{ ratingLabels[app.eopt[cat]] }}</span>
                      </div>
                      <p class="text-[10px] text-gray-500 leading-tight max-w-[130px]">{{ definition(cat, app.eopt[cat]) }}</p>
                    </div>
                    <span v-else class="text-gray-300">—</span>
                  </td>
                </template>

                <!-- Remarks column -->
                <td class="px-3 py-3 text-center">
                  <textarea v-if="isSecretariat"
                    v-model="remarks[app.id]"
                    @input="markDirty(app.id)"
                    rows="2"
                    class="text-xs border border-gray-200 rounded px-2 py-1 w-28 resize-none"
                    placeholder="Optional"
                  ></textarea>
                  <span v-else class="text-xs text-gray-500 truncate block max-w-[100px]">{{ app.eopt?.remarks ?? '—' }}</span>
                </td>

                <!-- Save button (secretariat only) -->
                <td v-if="isSecretariat" class="px-3 py-3 text-center">
                  <button
                    @click="saveRating(app.id)"
                    :disabled="saving[app.id] || !dirty(app.id)"
                    class="text-xs px-3 py-1 rounded font-medium transition disabled:opacity-40"
                    :class="dirty(app.id)
                      ? 'bg-primary text-white hover:bg-primary-dark'
                      : 'bg-gray-100 text-gray-400 cursor-not-allowed'"
                  >{{ saving[app.id] ? 'Saving' : 'Save' }}</button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <p v-if="error" class="text-sm text-red-600">{{ error }}</p>

      <!-- Navigation -->
      <div class="flex justify-between pt-2">
        <BaseButton :href="`/hrmpsb/bei-rating/${vacancyId}`" variant="secondary">← BEI Rating</BaseButton>
        <BaseButton :href="`/hrmpsb/background-check/${vacancyId}`">Background Investigation →</BaseButton>
      </div>
    </div>
  </HrmpsbLayout>

  <!-- Applicant Context Drawer -->
  <ApplicantContextDrawer
    v-model="drawerOpen"
    :application-id="drawerAppId"
    :vacancy-id="props.vacancyId"
    :display-code="drawerDisplayCode" />
</template>

<script setup>
import BaseButton from '@/Components/UI/BaseButton.vue'
import { ref, reactive, onMounted } from 'vue'
import HrmpsbLayout from '@/Layouts/HrmpsbLayout.vue'
import VacancyBanner from '@/Components/Hrmpsb/VacancyBanner.vue'
import ApplicantContextDrawer from '@/Components/Hrmpsb/ApplicantContextDrawer.vue'
import api from '@/services/api'
import { useToast } from '@/composables/useToast'
import { useUnsavedGuard } from '@/composables/useUnsavedGuard'

const props = defineProps({ vacancyId: Number })
const toast = useToast()

const loading = ref(true)
const error = ref(null)
const vacancy = ref(null)
const applications = ref([])
const isSecretariat = ref(false)
const categories = ref([])
const ratingLevels = ['very_high', 'high', 'average', 'low', 'very_low']
const ratingLabels = ref({})
const definitionsMap = ref({})
const saving = reactive({})
const dirtyMap = reactive({})

const ratings = reactive({})
const remarks = reactive({})

// Drawer state
const drawerOpen       = ref(false)
const drawerAppId      = ref(null)
const drawerDisplayCode = ref('')

function openDrawer(app) {
  drawerAppId.value = app.id
  drawerDisplayCode.value = app.token ?? ''
  drawerOpen.value = true
}

function categoryLabel(cat) {
  const map = {
    emotional_stability: 'Emotional\nStability',
    extraversion: 'Extraversion',
    openness_to_experience: 'Openness\nto Experience',
    agreeableness: 'Agreeableness',
    conscientiousness: 'Conscientiousness',
  }
  return map[cat] ?? cat
}

function definition(cat, rating) {
  return definitionsMap.value[cat]?.[rating] ?? ''
}

function ratingDotClass(rating) {
  return {
    very_high: 'bg-emerald-600',
    high:      'bg-green-500',
    average:   'bg-amber-400',
    low:       'bg-orange-500',
    very_low:  'bg-red-500',
  }[rating] ?? 'bg-gray-300'
}

function ratingColorClass(rating) {
  if (!rating) return ''
  return {
    very_high: 'bg-emerald-50 border-emerald-300 text-emerald-800',
    high:      'bg-green-50 border-green-300 text-green-800',
    average:   'bg-amber-50 border-amber-300 text-amber-800',
    low:       'bg-orange-50 border-orange-300 text-orange-800',
    very_low:  'bg-red-50 border-red-300 text-red-800',
  }[rating] ?? ''
}

function dirty(id) {
  return !!dirtyMap[id]
}

function markDirty(id) {
  dirtyMap[id] = true
}

function initApp(app) {
  if (!ratings[app.id]) {
    ratings[app.id] = {
      emotional_stability: app.eopt?.emotional_stability ?? '',
      extraversion: app.eopt?.extraversion ?? '',
      openness_to_experience: app.eopt?.openness_to_experience ?? '',
      agreeableness: app.eopt?.agreeableness ?? '',
      conscientiousness: app.eopt?.conscientiousness ?? '',
    }
  }
  if (remarks[app.id] === undefined) {
    remarks[app.id] = app.eopt?.remarks ?? ''
  }
}

async function load() {
  loading.value = true
  try {
    const { data } = await api.get(`/eopt/${props.vacancyId}`)
    vacancy.value = data.vacancy
    applications.value = data.applications
    isSecretariat.value = data.is_secretariat
    categories.value = data.categories
    ratingLabels.value = data.rating_labels
    definitionsMap.value = data.definitions

    data.applications.forEach(app => {
      initApp(app)
      dirtyMap[app.id] = false
    })
  } catch (e) {
    error.value = e.response?.data?.message ?? 'Failed to load EOPT data.'
  } finally {
    loading.value = false
  }
}

async function saveRating(appId) {
  saving[appId] = true
  error.value = null
  try {
    await api.post(`/eopt/${props.vacancyId}`, {
      application_id: appId,
      ...ratings[appId],
      remarks: remarks[appId] || null,
    })
    dirtyMap[appId] = false
    toast.success('EOPT rating saved.')
    const app = applications.value.find(a => a.id === appId)
    if (app) {
      app.eopt = {
        emotional_stability: ratings[appId].emotional_stability,
        extraversion: ratings[appId].extraversion,
        openness_to_experience: ratings[appId].openness_to_experience,
        agreeableness: ratings[appId].agreeableness,
        conscientiousness: ratings[appId].conscientiousness,
        remarks: remarks[appId] || null,
      }
    }
  } catch (e) {
    error.value = e.response?.data?.message ?? 'Failed to save EOPT rating.'
    // The message under the table can be off screen.
    toast.error(error.value)
  } finally {
    saving[appId] = false
  }
}

useUnsavedGuard(() => Object.values(dirtyMap).some(Boolean))

onMounted(load)
</script>

