export const formatINR = (value) => {
  const num = Number(value ?? 0);
  if (Number.isNaN(num)) return '₹0.00';
  return new Intl.NumberFormat('en-IN', {
    style: 'currency',
    currency: 'INR',
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  }).format(num);
};

export const formatDate = (value) => {
  if (!value) return '—';
  const d = new Date(value);
  if (Number.isNaN(d.getTime())) return String(value).slice(0, 10);
  return d.toLocaleDateString('en-IN', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  });
};

export const todayISO = () => {
  const now = new Date();
  const offset = now.getTimezoneOffset() * 60000;
  return new Date(now.getTime() - offset).toISOString().slice(0, 10);
};

export const monthStartISO = () => {
  const now = new Date();
  return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-01`;
};

export const getErrorMessage = (error, fallback = 'Something went wrong. Please try again.') => {
  const data = error?.response?.data;
  if (!data) return error?.message || fallback;

  if (typeof data.available_stock === 'number' && typeof data.requested_quantity === 'number') {
    return `${data.message} (Available: ${data.available_stock}, Requested: ${data.requested_quantity})`;
  }

  if (data.errors && typeof data.errors === 'object') {
    const messages = Object.values(data.errors).flat().filter(Boolean);
    if (messages.length > 0) return messages.join(' ');
  }

  return data.message || fallback;
};

export const paymentBadgeClass = (status) => {
  switch (String(status || '').toLowerCase()) {
    case 'paid':
      return 'bg-success-subtle text-success border border-success-subtle';
    case 'partial':
      return 'bg-warning-subtle text-warning-emphasis border border-warning-subtle';
    case 'unpaid':
      return 'bg-danger-subtle text-danger border border-danger-subtle';
    default:
      return 'bg-secondary-subtle text-secondary';
  }
};

export const movementBadgeClass = (type) => {
  switch (type) {
    case 'opening':
    case 'purchase_in':
    case 'adjustment_in':
    case 'return':
      return 'bg-success-subtle text-success';
    case 'sale':
    case 'adjustment_out':
      return 'bg-danger-subtle text-danger';
    default:
      return 'bg-secondary-subtle text-secondary';
  }
};
