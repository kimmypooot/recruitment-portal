import axios from 'axios'

/**
 * Where a signed-in staff member lands. The Appointing Authority goes straight
 * to their own page, whatever their system role.
 */
export async function staffHome(token, role) {
  try {
    const { data } = await axios.get('/api/hrmpsb/my-role', { headers: { Authorization: `Bearer ${token}` } })
    if (data.composition?.hrmpsb_role === 'appointing-authority') return '/appointing-authority/dashboard'
  } catch { /* fall back to the role's own dashboard */ }

  return role === 'admin' ? '/admin/dashboard' : '/hrmpsb/dashboard'
}
