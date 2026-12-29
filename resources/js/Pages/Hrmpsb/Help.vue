<template>
  <HrmpsbLayout title="Help & Guide">
    <div class="space-y-4 pb-20 sm:pb-6">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">Help &amp; Guide</h1>
        <p class="text-sm text-gray-500 mt-1">How the board evaluates applicants, stage by stage.</p>
      </div>

      <nav aria-label="Help topics" class="flex flex-wrap gap-2 bg-white border border-gray-200 rounded-xl shadow-xs p-4">
        <a v-for="s in sections" :key="s.id" :href="`#${s.id}`"
          class="px-3 py-1.5 rounded-lg text-xs font-medium text-gray-600 bg-gray-100 hover:bg-primary/10 hover:text-primary transition-colors">
          {{ s.label }}
        </a>
      </nav>

      <section id="process" :class="sectionCard">
        <h2 class="text-lg font-bold text-gray-900 mb-4">1. The Process at a Glance</h2>
        <ProcessSwimlane />
      </section>

      <section id="start" :class="sectionCard">
        <h2 class="text-lg font-bold text-gray-900 mb-3">2. Before You Start</h2>
        <ul class="space-y-2 text-sm text-gray-600 leading-relaxed list-disc pl-5">
          <li>Open a vacancy from the <Link href="/hrmpsb/dashboard" class="text-primary hover:underline font-medium">Dashboard</Link>. The stages for that vacancy then appear in the sidebar. A padlock means an earlier stage is not finished.</li>
          <li>You need an active board seat. If a page says you are not an active HRMPSB member, ask an Admin to check Admin → HRMPSB.</li>
          <li>From QS onward you see an application number instead of a name. Names appear once they are unmasked for Deliberation. Do not share names you recognise.</li>
          <li>Locking a stage closes it for everyone. Check that all members have finished first.</li>
        </ul>
      </section>

      <section id="stages" :class="sectionCard">
        <h2 class="text-lg font-bold text-gray-900 mb-4">3. Stage by Stage</h2>
        <ol class="space-y-4">
          <li v-for="(s, i) in stages" :key="s.name" class="flex gap-3">
            <span class="flex-shrink-0 w-6 h-6 rounded-full bg-primary/10 text-primary text-xs font-bold flex items-center justify-center">{{ i + 1 }}</span>
            <div class="min-w-0">
              <h3 class="text-sm font-semibold text-gray-900">{{ s.name }}</h3>
              <p class="text-xs font-medium text-gray-500">{{ s.who }}</p>
              <p class="mt-1 text-sm text-gray-600 leading-relaxed">{{ s.how }}</p>
            </div>
          </li>
        </ol>
      </section>

      <section id="conflict" :class="sectionCard">
        <h2 class="text-lg font-bold text-gray-900 mb-1">4. Conflict of Interest</h2>
        <p class="text-sm text-gray-600 leading-relaxed">
          If you apply for a vacancy, the portal removes you from its evaluation, and withdrawing your application does not undo this.
          If a relative applies, or you have another conflict, tell the Secretariat before you rate anyone. They record it under Admin → Vacancies → Recusals.
          You can still evaluate other vacancies.
        </p>
      </section>

      <section id="troubleshooting" :class="sectionCard">
        <h2 class="text-lg font-bold text-gray-900 mb-4">5. Common Problems</h2>
        <div class="space-y-2">
          <details v-for="item in troubleshooting" :key="item.q" class="group rounded-xl border border-gray-200 open:border-primary/30 open:bg-primary/5 transition-colors">
            <summary class="flex items-center justify-between gap-3 px-4 py-3 cursor-pointer text-sm font-medium text-gray-800 select-none">
              {{ item.q }}
              <Icon name="chevronDown" :size="4" class="flex-shrink-0 text-gray-400 group-open:rotate-180 transition-transform" />
            </summary>
            <p class="px-4 pb-4 text-sm text-gray-600 leading-relaxed">{{ item.a }}</p>
          </details>
        </div>
      </section>
    </div>
  </HrmpsbLayout>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import HrmpsbLayout from '@/Layouts/HrmpsbLayout.vue'
import Icon from '@/Components/UI/Icon.vue'
import ProcessSwimlane from '@/Components/Hrmpsb/ProcessSwimlane.vue'

const sectionCard = 'scroll-mt-24 bg-white border border-gray-200 rounded-xl shadow-xs p-6'

const sections = [
  { id: 'process', label: 'Process' },
  { id: 'start', label: 'Before You Start' },
  { id: 'stages', label: 'Stage by Stage' },
  { id: 'conflict', label: 'Conflict of Interest' },
  { id: 'troubleshooting', label: 'Common Problems' },
]

const stages = [
  { name: 'Pre-Assessment', who: 'Secretariat, HR Chief or Admin', how: 'Check each applicant\'s requirements and save. If requirements are incomplete, remarks are required. Other members can read this page.' },
  { name: 'QS Evaluation', who: 'Secretariat first, then every member', how: 'Mark whether education, experience, training and eligibility meet the standard. When the stage is locked, an applicant qualifies only if more than half of the evaluations say qualified. A tie is not enough.' },
  { name: 'Written Exam (TWE)', who: 'Secretariat, HR Chief or Admin schedule; any active member can encode', how: 'Schedule the qualified applicants and send the notice, then encode the scores. The passing mark is 70%. A score can be corrected until the applicant is rated in the BEI.' },
  { name: 'CBWE', who: 'Every member rates; Secretariat locks', how: 'Rate each competency from 1 to 5, one applicant at a time. Locking opens the applicants\' documents to the board.' },
  { name: 'Interview (BEI)', who: 'Secretariat schedules and locks; every member rates', how: 'Only applicants who passed the TWE can be interviewed. Rate every competency from 1 to 5.' },
  { name: 'EOPT', who: 'Secretariat, HR Chief or Admin', how: 'Encode the result for each of the five traits. This opens after the BEI is locked.' },
  { name: 'Background Investigation', who: 'Secretariat, HR Chief or Admin', how: 'Send the investigator a link, which works for 30 days. The investigator needs no account. Lock the stage after the reports are in; it cannot be unlocked.' },
  { name: 'Deliberation', who: 'Chairperson decides; Chairperson or Secretariat locks', how: 'The Secretariat, HR Chief or Admin unmasks the names. The Chairperson then endorses or does not recommend each applicant and sets the rank. After locking, generate the Comparative Assessment Result.' },
  { name: 'Appointing Authority', who: 'Appointing Authority', how: 'Picks one endorsed applicant. The appointment is final and the vacancy becomes Filled. The Secretariat then prepares CS Forms 33-A, 33-B and Form 1.' },
]

const troubleshooting = [
  { q: 'A stage in the sidebar has a padlock', a: 'An earlier stage is not finished or not locked. Hover over the item to see which one.' },
  { q: 'I am blocked because of a conflict of interest', a: 'You applied for that vacancy or were recused from it. If the recusal is a mistake, ask an Admin to check it. A recusal caused by your own application cannot be removed.' },
  { q: 'I cannot change my rating', a: 'The stage is locked. Tell the Secretariat.' },
  { q: 'An applicant says no exam notice arrived', a: '"Notified" means the email was queued, not delivered. Check the address and the spam folder, then contact the applicant directly.' },
  { q: 'An applicant is missing from the exam or interview list', a: 'Disqualified and withdrawn applicants are not listed. For the BEI, the applicant must also have passed the TWE.' },
]
</script>
