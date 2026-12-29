<template>
  <figure>
    <!-- Drawn from md up. Below that the text would be too small, so the same steps are listed. -->
    <svg :viewBox="`0 0 ${WIDTH} ${HEIGHT}`" class="hidden md:block w-full max-w-4xl mx-auto" role="img" aria-label="Swimlane chart of the recruitment process, from publishing a vacancy to the CS Forms">
      <defs>
        <marker id="swimlane-arrow" viewBox="0 0 8 8" refX="6" refY="4" markerWidth="7" markerHeight="7" orient="auto">
          <path d="M0 0L8 4L0 8Z" class="fill-gray-500" />
        </marker>
      </defs>
      <g v-for="(lane, i) in LANES" :key="i">
        <rect :x="i * 152" y="0" width="152" :height="HEIGHT" :class="i % 2 ? 'fill-white' : 'fill-gray-50'" class="stroke-gray-200" />
        <rect :x="i * 152" y="0" width="152" height="44" class="fill-primary stroke-white" />
        <text v-for="(line, n) in lane" :key="n" :x="i * 152 + 76" :y="26 + (n - (lane.length - 1) / 2) * 14" text-anchor="middle" class="fill-white text-[12px] font-semibold">{{ line }}</text>
      </g>
      <path v-for="(l, i) in LINES" :key="`l${i}`" :d="l.d" fill="none" stroke-width="1.5" :stroke-dasharray="l.end ? '4 3' : null" class="stroke-gray-500" marker-end="url(#swimlane-arrow)" />
      <g v-for="(b, i) in BOXES" :key="`b${i}`">
        <rect :x="b.x" :y="b.y" :width="b.w" :height="b.h" rx="6" :class="b.end ? 'fill-red-50 stroke-red-300' : 'fill-white stroke-primary'" />
        <text v-for="(line, n) in b.text" :key="n" :x="b.cx" :y="b.cy + 4 + (n - (b.text.length - 1) / 2) * 14" text-anchor="middle" class="text-[12px]" :class="b.end ? 'fill-red-800' : 'fill-gray-900'">{{ line }}</text>
      </g>
    </svg>

    <ol class="md:hidden space-y-2 text-sm">
      <li v-for="(b, i) in BOXES" :key="i" class="rounded-lg border px-3 py-2" :class="b.end ? 'border-red-200 bg-red-50' : 'border-gray-200'">
        <span class="block text-xs font-semibold text-gray-500">{{ LANES[b.lane].join(' ') }}</span>
        {{ b.text.join(' ') }}
      </li>
    </ol>

    <figcaption class="mt-3 text-xs text-gray-500">
      Dashed lines show where an applicant leaves the process. CAR is the Comparative Assessment Result.
    </figcaption>
  </figure>
</template>

<script setup>
import { BOXES, HEIGHT, LANES, LINES, WIDTH } from './processSwimlane'
</script>
