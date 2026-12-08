// @vitest-environment jsdom
import { mount } from '@vue/test-utils'
import { expect, test } from 'vitest'
import DocRemarkCell from '../Components/Hrmpsb/PreAssessment/DocRemarkCell.vue'
import YesNoChip from '../Components/Hrmpsb/PreAssessment/YesNoChip.vue'

test('the secretariat can set a document status', async () => {
  const wrapper = mount(DocRemarkCell)
  await wrapper.find('select').setValue('false')
  expect(wrapper.emitted('update:status')).toEqual([[false]])
})

test('an unassessed result is a dash, not "No"', () => {
  expect(mount(YesNoChip, { props: { value: null, yes: 'Qualified', no: 'Not Qualified' } }).text()).toBe('—')
})
