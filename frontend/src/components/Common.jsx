import Icon from './Icon';

export function StatCard({ title, value, subtitle, icon, accent = 'primary' }) {
  return (
    <div className="card stat-card h-100 border-0 shadow-sm">
      <div className="card-body d-flex flex-column justify-content-between">
        <div className="d-flex justify-content-between align-items-start gap-2 mb-2">
          <span className="text-secondary small fw-semibold text-uppercase tracking-wide">{title}</span>
          <span className={`stat-icon-badge bg-${accent}-subtle text-${accent}`}>
            <Icon name={icon} size={18} />
          </span>
        </div>
        <div className="fs-4 fw-bold text-dark">{value}</div>
        {subtitle && <div className="text-secondary small mt-1">{subtitle}</div>}
      </div>
    </div>
  );
}

export function LoadingSpinner({ label = 'Loading...' }) {
  return (
    <div className="d-flex align-items-center justify-content-center gap-2 py-5 text-secondary">
      <div className="spinner-border spinner-border-sm text-primary" role="status" />
      <span>{label}</span>
    </div>
  );
}

export function ErrorAlert({ message, onClose }) {
  if (!message) return null;
  return (
    <div className="alert alert-danger d-flex align-items-center justify-content-between gap-2 py-2 px-3" role="alert">
      <div className="d-flex align-items-center gap-2">
        <Icon name="alert" size={16} />
        <span>{message}</span>
      </div>
      {onClose && (
        <button type="button" className="btn-close btn-sm" aria-label="Close" onClick={onClose} />
      )}
    </div>
  );
}

export function SuccessAlert({ message, onClose }) {
  if (!message) return null;
  return (
    <div className="alert alert-success d-flex align-items-center justify-content-between gap-2 py-2 px-3" role="alert">
      <span>{message}</span>
      {onClose && (
        <button type="button" className="btn-close btn-sm" aria-label="Close" onClick={onClose} />
      )}
    </div>
  );
}

export function EmptyState({ title = 'No records found', description = '' }) {
  return (
    <div className="text-center py-5 text-secondary">
      <div className="fw-semibold text-dark mb-1">{title}</div>
      {description && <div className="small">{description}</div>}
    </div>
  );
}

export function SearchInput({ value, onChange, placeholder = 'Search...', className = '' }) {
  return (
    <div className={`input-group ${className}`}>
      <span className="input-group-text bg-white border-end-0 text-secondary">
        <Icon name="search" size={15} />
      </span>
      <input
        type="text"
        className="form-control border-start-0 ps-0"
        value={value}
        onChange={(e) => onChange(e.target.value)}
        placeholder={placeholder}
      />
    </div>
  );
}

export function Pagination({ meta, onPageChange }) {
  if (!meta || !meta.last_page || meta.last_page <= 1) return null;
  return (
    <div className="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
      <span className="small text-secondary">
        Showing {meta.from || 0}–{meta.to || 0} of {meta.total || 0}
      </span>
      <div className="btn-group btn-group-sm">
        <button
          type="button"
          className="btn btn-outline-secondary"
          disabled={meta.current_page <= 1}
          onClick={() => onPageChange(meta.current_page - 1)}
        >
          Previous
        </button>
        <span className="btn btn-outline-secondary disabled">
          Page {meta.current_page} / {meta.last_page}
        </span>
        <button
          type="button"
          className="btn btn-outline-secondary"
          disabled={meta.current_page >= meta.last_page}
          onClick={() => onPageChange(meta.current_page + 1)}
        >
          Next
        </button>
      </div>
    </div>
  );
}

export function ConfirmationModal({
  show,
  title = 'Confirm Action',
  message,
  confirmLabel = 'Confirm',
  confirmVariant = 'danger',
  loading = false,
  onCancel,
  onConfirm,
}) {
  if (!show) return null;
  return (
    <div className="modal d-block app-modal-backdrop" tabIndex="-1" role="dialog">
      <div className="modal-dialog modal-dialog-centered">
        <div className="modal-content border-0 shadow">
          <div className="modal-header">
            <h5 className="modal-title fs-6 fw-bold">{title}</h5>
            <button type="button" className="btn-close" onClick={onCancel} disabled={loading} />
          </div>
          <div className="modal-body text-secondary">{message}</div>
          <div className="modal-footer">
            <button type="button" className="btn btn-light" onClick={onCancel} disabled={loading}>
              Cancel
            </button>
            <button type="button" className={`btn btn-${confirmVariant}`} onClick={onConfirm} disabled={loading}>
              {loading ? 'Processing...' : confirmLabel}
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}
