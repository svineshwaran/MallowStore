import api from './api';

export const inventoryService = {
  lowStock: async (threshold) => {
    const params = threshold !== '' && threshold !== null && threshold !== undefined ? { threshold } : {};
    return (await api.get('/inventory/low-stock', { params })).data;
  },
  movements: async (params = {}) => (await api.get('/inventory/movements', { params })).data,
  adjust: async (payload) => (await api.post('/inventory/adjust', payload)).data,
};
