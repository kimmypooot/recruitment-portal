<template>
  <div :class="$attrs.class">
    <label v-if="label" :for="id" class="block text-sm font-medium text-gray-700 mb-1.5">
      {{ label }}
      <span v-if="required" class="text-red-500">*</span>
      <span v-else-if="showOptional" class="text-gray-500 font-normal">(optional)</span>
    </label>

    <SelectRoot :model-value="internal" :disabled="disabled" :required="required" @update:model-value="pick">
      <SelectTrigger
        :id="id"
        v-bind="rest"
        :aria-invalid="invalid"
        :aria-describedby="describedBy ?? rest['aria-describedby']"
        class="flex w-full items-center justify-between gap-2 rounded-md border text-left text-gray-900 outline-none transition focus-visible:ring-[3px] focus-visible:ring-primary/30 disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-400"
        :class="[sizeClass, TONES[tone] ?? (invalid ? 'border-red-300 bg-white' : 'border-gray-200 bg-white focus-visible:border-primary')]"
      >
        <SelectValue :placeholder="shownPlaceholder">
          <span class="truncate" :class="selectedLabel === null ? 'text-gray-400' : ''">{{ selectedLabel ?? shownPlaceholder }}</span>
        </SelectValue>
        <SelectIcon class="text-gray-400"><Icon name="chevronDown" :size="4" /></SelectIcon>
      </SelectTrigger>

      <SelectPortal>
        <SelectContent position="popper" :side-offset="4"
          class="select-content z-[999] max-h-72 min-w-[var(--reka-select-trigger-width)] overflow-hidden rounded-md border border-gray-200 bg-white text-sm shadow-md">
          <SelectViewport class="p-1">
            <SelectGroup v-for="(group, i) in groups" :key="i">
              <SelectLabel v-if="group.label" class="px-2 py-1.5 text-xs font-semibold uppercase tracking-wide text-gray-500">{{ group.label }}</SelectLabel>
              <SelectItem v-for="opt in group.options" :key="key(opt.value)" :value="key(opt.value)" :disabled="opt.disabled"
                class="relative flex cursor-pointer select-none items-center rounded-sm py-1.5 pl-2 pr-8 text-sm text-gray-800 outline-none data-[disabled]:pointer-events-none data-[disabled]:opacity-50 data-[highlighted]:bg-gray-100">
                <SelectItemText>{{ opt.label }}</SelectItemText>
                <SelectItemIndicator class="absolute right-2 inline-flex items-center text-primary"><Icon name="check" :size="4" /></SelectItemIndicator>
              </SelectItem>
            </SelectGroup>
          </SelectViewport>
        </SelectContent>
      </SelectPortal>
    </SelectRoot>

    <p v-if="error" :id="`${id}-error`" class="mt-1.5 text-xs text-red-600">{{ error }}</p>
    <p v-else-if="hint" :id="`${id}-hint`" class="mt-1.5 text-xs text-gray-500">{{ hint }}</p>
  </div>
</template>

<script setup>
/**
 * Shared select, built on reka-ui's Select (shadcn-vue's base).
 * Give `options` (strings, {value, label, disabled?} objects, or groups
 * {label, options: [...]}), or write <option> / <optgroup> tags in the default
 * slot, as for a native select (v-for works). An option whose value is '' is a
 * real choice (such as "All"); a disabled one is the placeholder; with neither,
 * '' shows the placeholder prop.
 * `size`: md (matches BaseInput), sm (toolbars and compact forms), xs (table cells).
 */
import { Fragment, computed, useAttrs, useId, useSlots } from 'vue'
import {
  SelectContent, SelectGroup, SelectIcon, SelectItem, SelectItemIndicator, SelectItemText,
  SelectLabel, SelectPortal, SelectRoot, SelectTrigger, SelectValue, SelectViewport,
} from 'reka-ui'
import Icon from './Icon.vue'

const props = defineProps({
  modelValue: { type: [String, Number], default: '' },
  label: { type: String, default: '' },
  options: { type: Array, default: () => [] },
  placeholder: { type: String, default: '' },
  hint: { type: String, default: '' },
  error: { type: String, default: '' },
  required: { type: Boolean, default: false },
  showOptional: { type: Boolean, default: false },
  disabled: { type: Boolean, default: false },
  size: { type: String, default: 'md' },
  tone: { type: String, default: '' }, // success, warning or danger: colours the box to match the choice
  id: { type: String, default: null },
})

const emit = defineEmits(['update:modelValue'])
defineOptions({ inheritAttrs: false })

const attrs = useAttrs()
const rest = computed(() => { const { class: _class, ...others } = attrs; return others })

const autoId = useId()
const id = computed(() => props.id ?? autoId)

// reka-ui items need a non-empty string value.
const EMPTY = '__empty__'
const key = (value) => (value === '' || value === null || value === undefined ? EMPTY : String(value))

const TONES = {
  success: 'border-green-300 bg-green-50 text-green-700',
  warning: 'border-amber-300 bg-amber-50 text-amber-800',
  danger: 'border-red-300 bg-red-50 text-red-600',
}
const SIZES = { md: 'px-4 py-2.5 text-sm', sm: 'h-9 px-3 text-sm', xs: 'h-7 px-2 text-xs' }
const sizeClass = computed(() => SIZES[props.size] ?? SIZES.md)
const invalid = computed(() => !!props.error || [true, 'true'].includes(attrs['aria-invalid']))

const slots = useSlots()
const textOf = (node) => (typeof node.children === 'string' ? node.children : (node.children ?? []).map((c) => (typeof c === 'string' ? c : c.children ?? '')).join(''))
const fromTag = (node) => {
  const label = textOf(node).trim()
  return { value: node.props?.value ?? label, label, disabled: node.props?.disabled !== undefined && node.props.disabled !== false }
}
function fromSlot(nodes, out = []) {
  for (const node of nodes ?? []) {
    if (node.type === Fragment) fromSlot(node.children, out)
    else if (node.type === 'option') out.push(fromTag(node))
    else if (node.type === 'optgroup') out.push({ label: node.props?.label ?? '', options: fromSlot(node.children) })
  }
  return out
}
// A disabled option with no value, written first, is the placeholder.
const slotEntries = computed(() => fromSlot(slots.default?.()))
const slotPlaceholder = computed(() => {
  const first = slotEntries.value[0]
  return first && first.value === '' && first.disabled ? first.label : ''
})
const shownPlaceholder = computed(() => props.placeholder || slotPlaceholder.value)
const allEntries = computed(() => [...props.options, ...slotEntries.value.filter((e) => !(e.value === '' && e.disabled))])

const toOption = (opt) => (typeof opt === 'object' && opt !== null ? opt : { value: opt, label: String(opt) })
const groups = computed(() => allEntries.value.map(toOption).reduce((all, opt) => {
  if (opt.options) {
    all.push({ label: opt.label, options: opt.options.map(toOption) })
  } else {
    const last = all[all.length - 1]
    last && !last.label ? last.options.push(opt) : all.push({ label: '', options: [opt] })
  }
  return all
}, []))
const flat = computed(() => groups.value.flatMap((g) => g.options))

const internal = computed(() => {
  const current = props.modelValue ?? ''
  return current === '' && !flat.value.some((o) => key(o.value) === EMPTY) ? '' : key(current)
})
const selectedLabel = computed(() => flat.value.find((o) => key(o.value) === internal.value)?.label ?? null)

function pick(chosen) {
  emit('update:modelValue', flat.value.find((o) => key(o.value) === chosen)?.value ?? '')
}

const describedBy = computed(() => {
  if (props.error) return `${id.value}-error`
  if (props.hint) return `${id.value}-hint`
  return undefined
})
</script>
