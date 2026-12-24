import { useEffect, useState } from 'react';
import {
  ConfirmationModal,
  EmptyState,
  ErrorAlert,
  LoadingSpinner,
  Pagination,
  SearchInput,
  SuccessAlert,
} from '../components/Common';
import { customerService } from '../services/customerService';
import { formatDate, formatINR, getErrorMessage, paymentBadgeClass } from '../utils/format';

const EMPTY_CUSTOMER = {
  name: '',
  email: '',
  mobile: '',
  address: '',
  city: '',
  state: 'Tamil Nadu',
  pincode: '',
  gst_number: '',
};

export default function CustomersPage() {
  const [customers, setCustomers] = useState([]);
  const [meta, setMeta] = useState(null);
  const [search, setSearch] = useState('');
  const [page, setPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');

  // Inline customer form (NO modal popup).
  const [showForm, setShowForm] = useState(false);
  const [editing, setEditing] = useState(null);
  const [form, setForm] = useState(EMPTY_CUSTOMER);
  const [saving, setSaving] = useState(false);

  const [historyCustomer, setHistoryCustomer] = useState(null);
  const [historyLoading, setHistoryLoading] = useState(false);

  const [deleteTarget, setDeleteTarget] = useState(null);
  const [deleting, setDeleting] = useState(false);

  const loadCustomers = async (targetPage = page) => {
    setLoading(true);
    setError('');
    try {
      const res = await customerService.list({ page: targetPage, search: search || undefined });
      setCustomers(res.data.data || []);
      setMeta(res.data);
    } catch (err) {
      setError(getErrorMessage(err));
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    const timer = setTimeout(() => loadCustomers(page), 200);
    return () => clearTimeout(timer);
  }, [page, search]);

  const openCreate = () => {
    setEditing(null);
    setForm(EMPTY_CUSTOMER);
    setShowForm(true);
    window.scrollTo({ top: 0, behavior: 'smooth' });
  };

  const openEdit = (c) => {
    setEditing(c);
    setForm({
      name: c.name,
      email: c.email,
      mobile: c.mobile || '',
      address: c.address || '',
      city: c.city || '',
      state: c.state || '',
      pincode: c.pincode || '',
      gst_number: c.gst_number || '',
    });
    setShowForm(true);
    window.scrollTo({ top: 0, behavior: 'smooth' });
  };

  const openHistory = async (c) => {
    setHistoryLoading(true);
    setHistoryCustomer({ ...c, orders: [] });
    try {
      const res = await customerService.get(c.id);
      setHistoryCustomer(res.data);
    } catch (err) {
      setError(getErrorMessage(err));
      setHistoryCustomer(null);
    } finally {
      setHistoryLoading(false);
    }
  };

  const handleSave = async (e) => {
    e.preventDefault();
    setSaving(true);
    setError('');
    setSuccess('');
    try {
      if (editing) {
        await customerService.update(editing.id, form);
        setSuccess('Customer updated successfully.');
      } else {
        await customerService.create(form);
        setSuccess('Customer added successfully.');
      }
      setShowForm(false);
      setEditing(null);
      setForm(EMPTY_CUSTOMER);
      loadCustomers(editing ? page : 1);
    } catch (err) {
      setError(getErrorMessage(err));
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async () => {
    if (!deleteTarget) return;
    setDeleting(true);
    setError('');
    try {
      await customerService.remove(deleteTarget.id);
      setSuccess(`Deleted "${deleteTarget.name}".`);
      setDeleteTarget(null);
      loadCustomers(page);
    } catch (err) {
      setError(getErrorMessage(err));
      setDeleteTarget(null);
    } finally {
      setDeleting(false);
    }
  };

  return (
    <div>
      <div className="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
          <h2 className="h4 fw-bold mb-1">Customers</h2>
          <p className="text-secondary small mb-0">Manage customer contacts, GST details, purchase totals, and outstanding balances.</p>
        </div>
        <button
          type="button"
          className={`btn btn-sm ${showForm && !editing ? 'btn-outline-secondary' : 'btn-primary'}`}
          onClick={() => (showForm && !editing ? setShowForm(false) : openCreate())}
        >
          {showForm && !editing ? 'Close Form' : '+ Add Customer'}
        </button>
      </div>

      <ErrorAlert message={error} onClose={() => setError('')} />
      <SuccessAlert message={success} onClose={() => setSuccess('')} />

      {/* Inline Add / Edit Customer Form (no popup modal) */}
      {showForm && (
        <form onSubmit={handleSave} className="card border-0 shadow-sm mb-3 border-start border-4 border-primary">
          <div className="card-body">
            <div className="d-flex justify-content-between align-items-center mb-3">
              <h6 className="fw-bold mb-0">{editing ? `Edit Customer: ${editing.name}` : 'Add New Customer'}</h6>
              <button
                type="button"
                className="btn-close btn-sm"
                aria-label="Close"
                onClick={() => {
                  setShowForm(false);
                  setEditing(null);
                }}
              />
            </div>
            <div className="row g-3">
              <div className="col-md-4">
                <label className="form-label small fw-semibold">Email (Gmail) *</label>
                <input type="email" className="form-control form-control-sm" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} placeholder="name@gmail.com" required />
              </div>
              <div className="col-md-4">
                <label className="form-label small fw-semibold">Customer Name *</label>
                <input className="form-control form-control-sm" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} placeholder="Full name" required />
              </div>
              <div className="col-md-4">
                <label className="form-label small fw-semibold">Phone / Mobile</label>
                <input className="form-control form-control-sm" value={form.mobile} onChange={(e) => setForm({ ...form, mobile: e.target.value })} placeholder="Mobile number" />
              </div>
              <div className="col-md-6">
                <label className="form-label small fw-semibold">Address</label>
                <input className="form-control form-control-sm" value={form.address} onChange={(e) => setForm({ ...form, address: e.target.value })} />
              </div>
              <div className="col-md-2">
                <label className="form-label small fw-semibold">City</label>
                <input className="form-control form-control-sm" value={form.city} onChange={(e) => setForm({ ...form, city: e.target.value })} />
              </div>
              <div className="col-md-2">
                <label className="form-label small fw-semibold">State</label>
                <input className="form-control form-control-sm" value={form.state} onChange={(e) => setForm({ ...form, state: e.target.value })} />
              </div>
              <div className="col-md-2">
                <label className="form-label small fw-semibold">Pincode</label>
                <input className="form-control form-control-sm" value={form.pincode} onChange={(e) => setForm({ ...form, pincode: e.target.value })} />
              </div>
              <div className="col-md-4">
                <label className="form-label small fw-semibold">GST Number</label>
                <input className="form-control form-control-sm" value={form.gst_number} onChange={(e) => setForm({ ...form, gst_number: e.target.value })} placeholder="33ABCDE1234F1Z5" />
              </div>
              <div className="col-md-8 d-flex align-items-end justify-content-end gap-2">
                <button
                  type="button"
                  className="btn btn-sm btn-light"
                  onClick={() => {
                    setShowForm(false);
                    setEditing(null);
                  }}
                >
                  Cancel
                </button>
                <button type="submit" className="btn btn-sm btn-primary px-4" disabled={saving}>
                  {saving ? 'Saving...' : editing ? 'Update Customer' : 'Save Customer'}
                </button>
              </div>
            </div>
          </div>
        </form>
      )}

      <div className="card border-0 shadow-sm mb-3">
        <div className="card-body py-3">
          <SearchInput value={search} onChange={(v) => { setPage(1); setSearch(v); }} placeholder="Search by name, email, mobile, or GST..." />
        </div>
      </div>

      <div className="card border-0 shadow-sm">
        <div className="card-body">
          {loading ? (
            <LoadingSpinner label="Loading customers..." />
          ) : customers.length === 0 ? (
            <EmptyState title="No customers found" description="Add your first customer to start billing." />
          ) : (
            <div className="table-responsive">
              <table className="table table-hover align-middle small mb-0">
                <thead className="table-light">
                  <tr>
                    <th>Customer</th>
                    <th>Contact</th>
                    <th>GSTIN</th>
                    <th className="text-end">Invoices</th>
                    <th className="text-end">Total Purchase</th>
                    <th className="text-end">Balance Due</th>
                    <th className="text-end">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  {customers.map((c) => (
                    <tr key={c.id}>
                      <td>
                        <div className="fw-semibold">{c.name}</div>
                        <div className="text-secondary">{[c.city, c.state].filter(Boolean).join(', ') || '—'}</div>
                      </td>
                      <td>
                        <div>{c.email}</div>
                        <div className="text-secondary">{c.mobile || '—'}</div>
                      </td>
                      <td>{c.gst_number || <span className="text-secondary">—</span>}</td>
                      <td className="text-end">{c.orders_count ?? 0}</td>
                      <td className="text-end fw-semibold">{formatINR(c.total_purchase_amount || 0)}</td>
                      <td className={`text-end fw-semibold ${Number(c.outstanding_balance || 0) > 0 ? 'text-danger' : 'text-success'}`}>
                        {formatINR(c.outstanding_balance || 0)}
                      </td>
                      <td className="text-end text-nowrap">
                        <button type="button" className="btn btn-sm btn-outline-secondary me-1" onClick={() => openHistory(c)}>History</button>
                        <button type="button" className="btn btn-sm btn-outline-primary me-1" onClick={() => openEdit(c)}>Edit</button>
                        <button type="button" className="btn btn-sm btn-outline-danger" onClick={() => setDeleteTarget(c)}>Delete</button>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
          <Pagination meta={meta} onPageChange={setPage} />
        </div>
      </div>

      {historyCustomer && (
        <div className="card border-0 shadow-sm mt-3">
          <div className="card-body">
            <div className="d-flex justify-content-between align-items-center mb-3">
              <div>
                <h6 className="fw-bold mb-0">{historyCustomer.name} — Purchase History</h6>
                <div className="small text-secondary">{historyCustomer.email}</div>
              </div>
              <button type="button" className="btn-close btn-sm" onClick={() => setHistoryCustomer(null)} />
            </div>

            {historyLoading ? (
              <LoadingSpinner label="Loading purchase history..." />
            ) : (
              <>
                <div className="row g-2 mb-3">
                  <div className="col-4">
                    <div className="bg-light rounded p-2 text-center small">
                      <div className="text-secondary">Total Purchase</div>
                      <div className="fw-bold">{formatINR(historyCustomer.total_purchase_amount || 0)}</div>
                    </div>
                  </div>
                  <div className="col-4">
                    <div className="bg-light rounded p-2 text-center small">
                      <div className="text-secondary">Paid</div>
                      <div className="fw-bold text-success">{formatINR(historyCustomer.total_paid_amount || 0)}</div>
                    </div>
                  </div>
                  <div className="col-4">
                    <div className="bg-light rounded p-2 text-center small">
                      <div className="text-secondary">Outstanding</div>
                      <div className="fw-bold text-danger">{formatINR(historyCustomer.outstanding_balance || 0)}</div>
                    </div>
                  </div>
                </div>

                {(!historyCustomer.orders || historyCustomer.orders.length === 0) ? (
                  <EmptyState title="No invoices yet" />
                ) : (
                  <div className="table-responsive">
                    <table className="table table-sm align-middle small mb-0">
                      <thead className="table-light">
                        <tr>
                          <th>Invoice #</th>
                          <th>Date</th>
                          <th className="text-end">Total</th>
                          <th className="text-end">Due</th>
                          <th>Status</th>
                        </tr>
                      </thead>
                      <tbody>
                        {historyCustomer.orders.map((o) => (
                          <tr key={o.id}>
                            <td className="fw-semibold">{o.order_number}</td>
                            <td>{formatDate(o.invoice_date || o.created_at)}</td>
                            <td className="text-end">{formatINR(o.grand_total)}</td>
                            <td className="text-end">{formatINR(o.balance_due)}</td>
                            <td><span className={`badge ${paymentBadgeClass(o.payment_status)}`}>{o.payment_status}</span></td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                )}
              </>
            )}
          </div>
        </div>
      )}

      <ConfirmationModal
        show={Boolean(deleteTarget)}
        title="Delete Customer"
        message={`Delete "${deleteTarget?.name}"? Customers with existing invoices cannot be deleted.`}
        confirmLabel="Delete"
        loading={deleting}
        onCancel={() => setDeleteTarget(null)}
        onConfirm={handleDelete}
      />
    </div>
  );
}
