import api from './api';

export const businessProfileService = {
  get: async () => (await api.get('/business-profile')).data,
  save: async (payload) => (await api.put('/business-profile', payload)).data,
  uploadLogo: async (file) => {
    const formData = new FormData();
    formData.append('logo', file);
    return (
      await api.post('/business-profile/logo', formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })
    ).data;
  },
  deleteLogo: async () => (await api.delete('/business-profile/logo')).data,
};
