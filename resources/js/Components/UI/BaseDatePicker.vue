<template>
  <div :class="$attrs.class">
    <label v-if="label" :for="id" class="block text-sm font-medium text-gray-700 mb-1.5">
      {{ label }}
      <span v-if="required" class="text-red-500">*</span>
      <span v-else-if="showOptional" class="text-gray-500 font-normal">(optional)</span>
    </label>

    <PopoverRoot v-model:open="open">
      <div class="relative">
        <PopoverTrigger :id="id" v-bind="rest" :disabled="disabled" :aria-invalid="!!error || invalid" :aria-label="label || placeholder"
          class="flex w-full items-center gap-2 rounded-md border bg-white text-left outline-none transition focus-visible:ring-[3px] focus-visible:ring-primary/30 focus-visible:border-primary disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-400"
          :class="[sm ? 'px-3 py-2 text-sm' : 'px-3.5 py-2.5 text-sm', error || invalid ? 'border-red-300' : 'border-gray-200', clearable && modelValue ? 'pr-9' : '']">
          <Icon name="calendar" :size="4" class="shrink-0 text-gray-400" />
          <span class="truncate" :class="modelValue ? 'text-gray-900' : 'text-gray-400'">{{ shown }}</span>
        </PopoverTrigger>
        <button v-if="clearable && modelValue && !disabled" type="button" aria-label="Clear date"
          class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-400 hover:text-gray-600"
          @click="$emit('update:modelValue', '')">
          <Icon name="close" :size="4" />
        </button>
      </div>

      <PopoverPortal>
        <PopoverContent align="start" :side-offset="4" :collision-padding="8"
          class="z-[999] rounded-xl border border-gray-200 bg-white p-3 shadow-lg outline-none data-[state=open]:animate-in data-[state=open]:fade-in-0 data-[state=open]:zoom-in-95">
          <CalendarRoot v-slot="{ weekDays, grid }" :model-value="value" v-model:placeholder="placeholderDate"
            :min-value="minDate" :max-value="maxDate" locale="en-PH" :week-starts-on="0" fixed-weeks
            @update:model-value="pick">
            <CalendarHeader class="mb-2 flex items-center gap-1">
              <CalendarPrev class="rounded-md p-1.5 text-gray-500 hover:bg-gray-100 disabled:opacity-40" aria-label="Previous month">
                <Icon name="chevronLeft" :size="4" />
              </CalendarPrev>
              <div class="flex flex-1 items-center justify-center gap-1">
                <BaseSelect size="xs" :model-value="String(placeholderDate.month)" :options="monthOptions" aria-label="Month"
                  @update:model-value="setMonth" />
                <BaseSelect size="xs" :model-value="String(placeholderDate.year)" :options="yearOptions" aria-label="Year"
                  @update:model-value="setYear" />
              </div>
              <CalendarNext class="rounded-md p-1.5 text-gray-500 hover:bg-gray-100 disabled:opacity-40" aria-label="Next month">
                <Icon name="chevronRight" :size="4" />
              </CalendarNext>
            </CalendarHeader>

            <CalendarGrid v-for="month in grid" :key="month.value.toString()" class="w-full border-collapse">
              <CalendarGridHead>
                <CalendarGridRow class="flex">
                  <CalendarHeadCell v-for="day in weekDays" :key="day" class="w-9 text-center text-xs font-medium text-gray-500">{{ day }}</CalendarHeadCell>
                </CalendarGridRow>
              </CalendarGridHead>
              <CalendarGridBody>
                <CalendarGridRow v-for="(week, i) in month.rows" :key="i" class="mt-1 flex">
                  <CalendarCell v-for="date in week" :key="date.toString()" :date="date" class="p-0">
                    <CalendarCellTrigger :day="date" :month="month.value"
                      class="flex h-9 w-9 items-center justify-center rounded-md text-sm text-gray-800 outline-none hover:bg-gray-100 focus-visible:ring-2 focus-visible:ring-primary/40 data-[outside-view]:text-gray-300 data-[disabled]:pointer-events-none data-[disabled]:text-gray-300 data-[unavailable]:line-through data-[today]:font-semibold data-[today]:text-primary data-[selected]:bg-primary data-[selected]:text-white data-[selected]:hover:bg-primary" />
                  </CalendarCell>
                </CalendarGridRow>
              </CalendarGridBody>
            </CalendarGrid>
          </CalendarRoot>
          <div v-if="time" class="mt-3 flex items-center gap-2 border-t border-gray-100 pt-3">
            <span class="text-xs font-medium text-gray-500">Time</span>
            <BaseTimeField class="flex-1" :model-value="timePart" label="Time" @update:model-value="setTime" />
            <button type="button" class="rounded-md bg-primary px-3 py-2 text-xs font-semibold text-white hover:bg-primary-dark" @click="open = false">Done</button>
          </div>
        </PopoverContent>
      </PopoverPortal>
    </PopoverRoot>

    <p v-if="error" :id="`${id}-error`" class="mt-1.5 text-xs text-red-600">{{ error }}</p>
    <p v-else-if="hint" :id="`${id}-hint`" class="mt-1.5 text-xs text-gray-500">{{ hint }}</p>
  </div>
</template>

<script setup>
/**
 * Shared date picker, shadcn-vue's pattern: a button that opens a calendar in a
 * popover (reka-ui Calendar). v-model is a 'YYYY-MM-DD' string, '' when empty,
 * the same value a native date input gave, so callers don't change. With
 * `time` it is 'YYYY-MM-DDTHH:mm', like a datetime-local input, and the
 * popover also holds a time field. Month and
 * year are selects so a birthday doesn't take a hundred clicks.
 */
import { computed, ref, useAttrs, watch } from 'vue'
import { today, getLocalTimeZone, parseDate } from '@internationalized/date'
import {
  CalendarCell, CalendarCellTrigger, CalendarGrid, CalendarGridBody, CalendarGridHead, CalendarGridRow,
  CalendarHeadCell, CalendarHeader, CalendarNext, CalendarPrev, CalendarRoot,
  PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger,
} from 'reka-ui'
import BaseSelect from './BaseSelect.vue'
import BaseTimeField from './BaseTimeField.vue'
import Icon from './Icon.vue'

defineOptions({ inheritAttrs: false })

const props = defineProps({
  modelValue: { type: String, default: '' },
  label: { type: String, default: '' },
  hint: { type: String, default: '' },
  error: { type: String, default: '' },
  invalid: { type: Boolean, default: false }, // red border without a message, when the page shows its own
  placeholder: { type: String, default: 'Select a date' },
  required: { type: Boolean, default: false },
  showOptional: { type: Boolean, default: false },
  disabled: { type: Boolean, default: false },
  clearable: { type: Boolean, default: false },
  time: { type: Boolean, default: false },
  sm: { type: Boolean, default: false },
  id: { type: String, default: null },
  min: { type: String, default: undefined },
  max: { type: String, default: undefined },
})

const emit = defineEmits(['update:modelValue'])

const attrs = useAttrs()
const rest = computed(() => Object.fromEntries(Object.entries(attrs).filter(([k]) => k !== 'class')))
const open = ref(false)

const datePart = computed(() => (props.modelValue || '').slice(0, 10))
const timePart = computed(() => (props.modelValue || '').slice(11, 16))
const safeParse = (s) => {
  try { return s ? parseDate(s.slice(0, 10)) : undefined } catch { return undefined }
}
const value = computed(() => safeParse(datePart.value))
const minDate = computed(() => safeParse(props.min))
const maxDate = computed(() => safeParse(props.max))

const placeholderDate = ref(value.value ?? minDate.value ?? today(getLocalTimeZone()))
watch(value, (v) => { if (v) placeholderDate.value = v })

const shown = computed(() => {
  const d = value.value
  if (!d) return props.placeholder
  const day = d.toDate(getLocalTimeZone()).toLocaleDateString('en-PH', { year: 'numeric', month: 'short', day: 'numeric' })
  if (!props.time || !timePart.value) return day
  const [h, m] = timePart.value.split(':').map(Number)
  return `${day}, ${((h + 11) % 12) + 1}:${String(m).padStart(2, '0')} ${h < 12 ? 'AM' : 'PM'}`
})

const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']
const monthOptions = MONTHS.map((label, i) => ({ value: String(i + 1), label }))

const yearOptions = computed(() => {
  const now = today(getLocalTimeZone()).year
  const from = minDate.value?.year ?? 1930
  const to = maxDate.value?.year ?? now + 10
  const years = []
  for (let y = to; y >= from; y--) years.push({ value: String(y), label: String(y) })
  return years
})

function setMonth(m) { placeholderDate.value = placeholderDate.value.set({ month: Number(m) }) }
function setYear(y) { placeholderDate.value = placeholderDate.value.set({ year: Number(y) }) }

function pick(date) {
  if (!props.time) {
    emit('update:modelValue', date ? date.toString() : '')
    open.value = false
    return
  }
  emit('update:modelValue', date ? `${date.toString()}T${timePart.value || '08:00'}` : '')
}

function setTime(t) {
  if (datePart.value) emit('update:modelValue', `${datePart.value}T${t || '08:00'}`)
}
</script>
