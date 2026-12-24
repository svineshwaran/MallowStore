import api, { API_BASE_URL } from './api';

export const reportService = {
  dashboard: async (threshold) => {
    const params = threshold !== undefined && threshold !== null && threshold !== '' ? { threshold } : {};
    return (await api.get('/dashboard/summary', { params })).data;
  },
  daily: async (date) => (await api.get('/reports/daily', { params: { date } })).data,
  weekly: async (start_date) => (await api.get('/reports/weekly', { params: { start_date } })).data,
  monthly: async (year, month) => (await api.get('/reports/monthly', { params: { year, month } })).data,
  yearly: async (year) => (await api.get('/reports/yearly', { params: { year } })).data,
  productSales: async (params = {}) => (await api.get('/reports/product-sales', { params })).data,
  customerSales: async (params = {}) => (await api.get('/reports/customer-sales', { params })).data,
  stock: async (params = {}) => (await api.get('/reports/stock', { params })).data,
  purchaseVsSales: async (params = {}) => (await api.get('/reports/purchase-vs-sales', { params })).data,
  profit: async (params = {}) => (await api.get('/reports/profit', { params })).data,
  payments: async (params = {}) => (await api.get('/reports/payments', { params })).data,
  outstanding: async () => (await api.get('/reports/outstanding')).data,
  getExportUrl: (type, params = {}) => {
    const query = new URLSearchParams(
      Object.entries(params).filter(([, v]) => v !== '' && v !== null && v !== undefined)
    ).toString();
    return `${API_BASE_URL}/reports/export/${type}${query ? `?${query}` : ''}`;
  },
};
