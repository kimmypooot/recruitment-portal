// @vitest-environment jsdom
import { mount } from '@vue/test-utils'
import { expect, test } from 'vitest'
import BaseSelect from '../Components/UI/BaseSelect.vue'
import DocRemarkCell from '../Components/Hrmpsb/PreAssessment/DocRemarkCell.vue'
import YesNoChip from '../Components/Hrmpsb/PreAssessment/YesNoChip.vue'

test('the secretariat can set a document status', async () => {
  const wrapper = mount(DocRemarkCell)
  wrapper.findComponent(BaseSelect).vm.$emit('update:modelValue', 'false')
  expect(wrapper.emitted('update:status')).toEqual([[false]])
})

test('an unassessed result is a dash, not "No"', () => {
  expect(mount(YesNoChip, { props: { value: null, yes: 'Qualified', no: 'Not Qualified' } }).text()).toBe('—')
})
