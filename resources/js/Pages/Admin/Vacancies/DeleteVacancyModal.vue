<template>
  <BaseModal :show="!!vacancy" title="Delete Vacancy" max-width="max-w-sm" @close="$emit('close')">
    <template v-if="vacancy">
        <h3 class="text-base font-semibold text-gray-900 mb-2">Delete Vacancy?</h3>
        <p class="text-sm text-gray-500 mb-6">
          "<strong>{{ vacancy.position_title }}</strong>" will be removed from all listings. This cannot be undone from this screen.
        </p>
        <div class="flex justify-end gap-3">
          <BaseButton variant="secondary" @click="$emit('close')">Cancel</BaseButton>
          <BaseButton variant="danger" @click="doDelete" :disabled="!!(deleting)">
            {{ deleting ? 'Deleting…' : 'Delete' }}
          </BaseButton>
        </div>
    </template>
  </BaseModal>
</template>

<script setup>
import BaseButton from '@/Components/UI/BaseButton.vue'
import { ref } from 'vue'
import axios from 'axios'
import BaseModal from '@/Components/UI/BaseModal.vue'
import { useToast } from '@/composables/useToast'

const props = defineProps({
  vacancy: { type: Object, default: null },
})
const emit = defineEmits(['close', 'deleted'])

const toast = useToast()
const deleting = ref(false)

function authHeaders() {
  const token = localStorage.getItem('auth_token')
  return token ? { Authorization: `Bearer ${token}` } : {}
}

async function doDelete() {
  deleting.value = true
  try {
    await axios.delete(`/api/vacancies/${props.vacancy.id}`, { headers: authHeaders() })
    toast.success('Vacancy deleted.')
    emit('deleted')
  } catch (e) {
    toast.error(e.response?.data?.message ?? 'Failed to delete vacancy.')
  } finally {
    deleting.value = false
  }
}
</script>
