// resources/js/services/api.js
import axios from 'axios';
import { useToast } from '@/composables/useToast';
import { useConflictBlock } from '@/composables/useConflictBlock';

const origin = window.location.origin
let sessionExpiredHandled = false

const api = axios.create({
  baseURL: `${origin}/api`,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
});

// Attach stored Bearer token on every request
api.interceptors.request.use((config) => {
  const token = localStorage.getItem('auth_token');
  if (token) config.headers.Authorization = `Bearer ${token}`;
  return config;
});

// A recused / conflicted evaluator is refused by the server; say why instead of a bare 403.
// Shared with the global axios in app.js, and shown once at a time.
let conflictShownAt = 0
export function notifyConflict(error) {
  if (error?.response?.status !== 403 || error.response.data?.code !== 'conflict_of_interest') return
  if (Date.now() - conflictShownAt < 5000) return
  conflictShownAt = Date.now()
  useConflictBlock().message.value = error.response.data.message ?? ''
  useToast().warning(error.response.data.message, 8000)
}

// Global error interceptor
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      const wasLoggedIn = !!localStorage.getItem('auth_token');
      localStorage.removeItem('auth_token');
      localStorage.removeItem('auth_user');
      localStorage.removeItem('auth_token_created_at');
      localStorage.removeItem('auth_remember');
      localStorage.removeItem('profile_complete');

      const onLoginPage = window.location.pathname === '/login';
      if (!onLoginPage && !sessionExpiredHandled) {
        sessionExpiredHandled = true;
        if (wasLoggedIn) {
          useToast().warning('Your session has expired. Please sign in again to continue.');
        }
        const next = encodeURIComponent(window.location.pathname + window.location.search);
        window.location.href = `${origin}/login?next=${next}`;
      }
    }
    if (error.response?.status === 403) {
      console.error('Forbidden — insufficient permissions');
    }
    notifyConflict(error);
    return Promise.reject(error);
  }
);

// Typed API service for Vacancies
export const vacancyApi = {
  index: (params) => api.get('/vacancies', { params }),
  show: (id) => api.get(`/vacancies/${id}`),
  store: (data) => api.post('/vacancies', data),
  update: (id, data) => api.patch(`/vacancies/${id}`, data),
  destroy: (id) => api.delete(`/vacancies/${id}`),
};

export const applicationApi = {
  myApplications: () => api.get('/my-applications'),
  // A FormData body (an employee's signed reply attached) is sent as multipart.
  submit: (data) => api.post('/applications', data, data instanceof FormData ? { headers: { 'Content-Type': 'multipart/form-data' } } : undefined),
  uploadDocument: (appId, formData) =>
    api.post(`/applications/${appId}/documents`, formData, {
      headers: { 'Content-Type': 'multipart/form-data' }
    }),
};

export const feedbackApi = {
  submit: (applicationId, data) => api.post(`/applications/${applicationId}/feedback`, data),
  list:   (params)              => api.get('/admin/feedbacks', { params }),
};

export default api;

export const profileApi = {
  show:   ()     => api.get('/profile'),
  update: (data) => api.put('/profile', data),
  uploadPhoto: (formData) =>
    api.post('/profile/photo', formData, { headers: { 'Content-Type': 'multipart/form-data' } }),
  uploadDocuments: (formData) =>
    api.post('/profile/documents', formData, { headers: { 'Content-Type': 'multipart/form-data' } }),

  addExperience:    (data)     => api.post('/profile/experiences', data),
  updateExperience: (id, data) => api.put(`/profile/experiences/${id}`, data),
  deleteExperience: (id)       => api.delete(`/profile/experiences/${id}`),

  addEducation:    (data)     => api.post('/profile/education', data),
  updateEducation: (id, data) => api.put(`/profile/education/${id}`, data),
  deleteEducation: (id)       => api.delete(`/profile/education/${id}`),

  addTraining:    (data)     => api.post('/profile/trainings', data),
  updateTraining: (id, data) => api.put(`/profile/trainings/${id}`, data),
  deleteTraining: (id)       => api.delete(`/profile/trainings/${id}`),
};
