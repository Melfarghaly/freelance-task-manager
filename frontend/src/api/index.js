import axios from 'axios'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || '/api',
  headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
})

// Request interceptor - attach token
api.interceptors.request.use((config) => {
  const token = localStorage.getItem('auth_token')
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

// Response interceptor - handle errors
api.interceptors.response.use(
  (res) => res,
  (err) => {
    if (err.response?.status === 401) {
      localStorage.removeItem('auth_token')
      localStorage.removeItem('auth_user')
      window.location.href = '/login'
    }
    return Promise.reject(err)
  }
)

export default api

// Auth
export const authApi = {
  login: (data) => api.post('/login', data),
  logout: () => api.post('/logout'),
  me: () => api.get('/me'),
  updateFcmToken: (token) => api.post('/fcm-token', { fcm_token: token }),
}

// Dashboard
export const dashboardApi = {
  index: () => api.get('/admin/dashboard'),
  hourlyChart: (days = 7) => api.get('/admin/dashboard/hourly-chart', { params: { days } }),
  clientStats: () => api.get('/admin/dashboard/client-stats'),
}

// Clients
export const clientApi = {
  list: (params) => api.get('/admin/clients', { params }),
  store: (data) => api.post('/admin/clients', data),
  show: (id) => api.get(`/admin/clients/${id}`),
  update: (id, data) => api.put(`/admin/clients/${id}`, data),
  delete: (id) => api.delete(`/admin/clients/${id}`),
  stats: (id) => api.get(`/admin/clients/${id}/stats`),
}

// Projects
export const projectApi = {
  list: (params) => api.get('/admin/projects', { params }),
  store: (data) => api.post('/admin/projects', data),
  update: (id, data) => api.put(`/admin/projects/${id}`, data),
  delete: (id) => api.delete(`/admin/projects/${id}`),
}

// Tasks
export const taskApi = {
  list: (params) => api.get('/admin/tasks', { params }),
  store: (data) => api.post('/admin/tasks', data),
  show: (id) => api.get(`/admin/tasks/${id}`),
  update: (id, data) => api.put(`/admin/tasks/${id}`, data),
  delete: (id) => api.delete(`/admin/tasks/${id}`),
  reorder: (tasks) => api.post('/admin/tasks/reorder', { tasks }),
  uploadAttachment: (id, file) => {
    const fd = new FormData(); fd.append('file', file)
    return api.post(`/admin/tasks/${id}/attachments`, fd, { headers: { 'Content-Type': 'multipart/form-data' } })
  },
  timeLogs: (id) => api.get(`/admin/tasks/${id}/time-logs`),
  addComment: (id, data) => api.post(`/admin/tasks/${id}/comments`, data),
}

// Timer
export const timerApi = {
  start: (task_id) => api.post('/admin/timer/start', { task_id }),
  stop: () => api.post('/admin/timer/stop'),
  active: () => api.get('/admin/timer/active'),
  storeLogs: (data) => api.post('/admin/time-logs', data),
  updateLog: (id, data) => api.put(`/admin/time-logs/${id}`, data),
  deleteLog: (id) => api.delete(`/admin/time-logs/${id}`),
}

// Invoices
export const invoiceApi = {
  list: (params) => api.get('/admin/invoices', { params }),
  store: (data) => api.post('/admin/invoices', data),
  show: (id) => api.get(`/admin/invoices/${id}`),
  update: (id, data) => api.put(`/admin/invoices/${id}`, data),
  delete: (id) => api.delete(`/admin/invoices/${id}`),
  addItem: (id, data) => api.post(`/admin/invoices/${id}/items`, data),
  updateItem: (invoiceId, itemId, data) => api.put(`/admin/invoices/${invoiceId}/items/${itemId}`, data),
  removeItem: (invoiceId, itemId) => api.delete(`/admin/invoices/${invoiceId}/items/${itemId}`),
  fromTaskLogs: (data) => api.post('/admin/invoices/from-task-logs', data),
  uninvoicedTasks: (client_id) => api.get('/admin/invoices/uninvoiced-tasks', { params: { client_id } }),
}

// Notes
export const noteApi = {
  list: (params) => api.get('/admin/notes', { params }),
  store: (data) => api.post('/admin/notes', data),
  update: (id, data) => api.put(`/admin/notes/${id}`, data),
  delete: (id) => api.delete(`/admin/notes/${id}`),
}

// Daily Journal
export const dailyApi = {
  show: (date) => api.get('/admin/daily-journal', { params: { date } }),
  update: (data) => api.post('/admin/daily-journal', data),
}

// Notifications
export const notifApi = {
  list: () => api.get('/notifications'),
  read: (id) => api.post(`/notifications/${id}/read`),
  readAll: () => api.post('/notifications/read-all'),
}

// Settings
export const settingsApi = {
  show: () => api.get('/admin/settings'),
  update: (data) => api.put('/admin/settings', data),
  changePassword: (data) => api.post('/admin/settings/change-password', data),
}

// Client API
export const clientTaskApi = {
  list: (params) => api.get('/client/tasks', { params }),
  store: (data) => api.post('/client/tasks', data),
  show: (id) => api.get(`/client/tasks/${id}`),
  updatePriority: (id, priority) => api.patch(`/client/tasks/${id}/priority`, { priority }),
  addComment: (id, body) => api.post(`/client/tasks/${id}/comments`, { body }),
  uploadAttachment: (id, file) => {
    const fd = new FormData()
    fd.append('file', file)
    return api.post(`/client/tasks/${id}/attachments`, fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
  },
}

export const clientInvoiceApi = {
  list: () => api.get('/client/invoices'),
  show: (id) => api.get(`/client/invoices/${id}`),
}
