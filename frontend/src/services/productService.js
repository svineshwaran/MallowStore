import api from './api';

export const productService = {
  list: async (params = {}) => (await api.get('/products', { params })).data,
  get: async (id) => (await api.get(`/products/${id}`)).data,
  create: async (payload) => (await api.post('/products', payload)).data,
  update: async (id, payload) => (await api.put(`/products/${id}`, payload)).data,
  remove: async (id) => (await api.delete(`/products/${id}`)).data,
  uploadImage: async (id, file) => {
    const formData = new FormData();
    formData.append('image', file);
    return (
      await api.post(`/products/${id}/image`, formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })
    ).data;
  },
  deleteImage: async (id) => (await api.delete(`/products/${id}/image`)).data,
  lowStock: async (threshold = 10) => (await api.get('/products/low-stock', { params: { threshold } })).data,
  listCategories: async () => (await api.get('/categories')).data,
  createCategory: async (payload) => (await api.post('/categories', payload)).data,
  updateCategory: async (id, payload) => (await api.put(`/categories/${id}`, payload)).data,
  deleteCategory: async (id) => (await api.delete(`/categories/${id}`)).data,
};
