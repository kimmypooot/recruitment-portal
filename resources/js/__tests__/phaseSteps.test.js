// @vitest-environment jsdom
import { mount } from '@vue/test-utils'
import { expect, test } from 'vitest'
import PhaseSteps from '../Components/Hrmpsb/PhaseSteps.vue'

const current = (flags) => mount(PhaseSteps, { props: { stage: 'qs', flags } }).find('[aria-current="step"]').text()

test('the current step follows the progress of the phase', () => {
  expect(current({})).toContain('Evaluate every applicant first')
  expect(current({ qs_exists: true })).toContain('Evaluate each applicant')
  expect(current({ qs_exists: true, next_action: { mine: true, text: 'Lock the QS evaluations when the board has finished.' } })).toContain('Lock the QS list')
})
