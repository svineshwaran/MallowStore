import api, { API_BASE_URL } from './api';

export const orderService = {
  list: async (params = {}) => (await api.get('/orders', { params })).data,
  get: async (id) => (await api.get(`/orders/${id}`)).data,
  create: async (payload) => (await api.post('/orders', payload)).data,
  recordPayment: async (id, payload) => (await api.post(`/orders/${id}/payments`, payload)).data,
  getPrintUrl: (id) => `${API_BASE_URL}/orders/${id}/print`,
};
