import { reactive } from 'vue'
import axios from 'axios'

const state = reactive({ show: false, title: '', src: '', isImage: false, loading: false, error: '' })
// Ignores a slow response for a document that was closed or replaced meanwhile.
let latest = 0

function release() {
  if (state.src) URL.revokeObjectURL(state.src)
  state.src = ''
}

/** Shows an applicant's document (an authenticated API url) in the in-page viewer. */
async function open(url, title = 'Document') {
  if (!url) return
  const request = ++latest
  release()
  Object.assign(state, { show: true, title, isImage: false, loading: true, error: '' })

  try {
    const token = localStorage.getItem('auth_token')
    const { data, headers } = await axios.get(url, {
      headers: token ? { Authorization: `Bearer ${token}` } : {},
      responseType: 'blob',
    })
    if (request !== latest) return

    // Only PDFs and pictures are rendered: anything else (e.g. HTML) must not run in this origin.
    const type = String(headers['content-type'] ?? '').split(';')[0]
    if (type !== 'application/pdf' && !/^image\/(png|jpe?g)$/.test(type)) {
      state.error = 'This file type cannot be previewed.'
      return
    }
    state.isImage = type.startsWith('image/')
    state.src = URL.createObjectURL(new Blob([data], { type }))
  } catch {
    if (request === latest) state.error = 'Could not open the document. It may not be available.'
  } finally {
    if (request === latest) state.loading = false
  }
}

function close() {
  latest++
  state.show = false
  release()
}

export function useDocumentViewer() {
  return { state, open, close }
}
