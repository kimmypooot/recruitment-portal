import { reactive, watch } from 'vue'

const copy = (form) => ({ competency_scores: { ...(form?.competency_scores ?? {}) }, remarks: form?.remarks ?? '' })
const fingerprint = (form) => JSON.stringify([Object.entries(form?.competency_scores ?? {}).sort(), form?.remarks ?? ''])

/**
 * Keeps each applicant's unsubmitted CBWE/BEI rating while the rater moves between applicants.
 * `saved(id)` returns what is already stored for that applicant.
 */
export function useRatingDrafts(applications, selectedId, ratingForm, saved) {
  const kept = reactive({})

  watch(selectedId, (id, previous) => {
    if (previous) kept[previous] = ratingForm.value
    if (id) ratingForm.value = kept[id] ?? copy(saved(id))
  })

  const isDirty = (id) => {
    const form = id === selectedId.value ? ratingForm.value : kept[id]
    return !!form && fingerprint(form) !== fingerprint(saved(id))
  }

  return {
    isDirty,
    hasUnsaved: () => applications.value.some((a) => isDirty(a.id)),
    /** After a submit: on to the next applicant still to be rated, if any. */
    advance(fromId) {
      delete kept[fromId]
      const list = applications.value
      const start = list.findIndex((a) => a.id === fromId)
      const next = [...list.slice(start + 1), ...list.slice(0, start)].find((a) => !a.my_rating)
      if (next && selectedId.value === fromId) selectedId.value = next.id
    },
  }
}
