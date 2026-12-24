import { useEffect, useState } from 'react';
import {
  EmptyState,
  ErrorAlert,
  LoadingSpinner,
  Pagination,
  SearchInput,
} from '../components/Common';
import Icon from '../components/Icon';
import InvoiceModal from '../components/InvoiceModal';
import { orderService } from '../services/orderService';
import { formatDate, formatINR, getErrorMessage, paymentBadgeClass } from '../utils/format';

export default function InvoicesPage({ businessProfile }) {
  const [orders, setOrders] = useState([]);
  const [meta, setMeta] = useState(null);
  const [search, setSearch] = useState('');
  const [statusFilter, setStatusFilter] = useState('');
  const [fromDate, setFromDate] = useState('');
  const [toDate, setToDate] = useState('');
  const [page, setPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [selectedOrder, setSelectedOrder] = useState(null);

  const loadOrders = async (targetPage = page) => {
    setLoading(true);
    setError('');
    try {
      const res = await orderService.list({
        page: targetPage,
        search: search || undefined,
        payment_status: statusFilter || undefined,
        from_date: fromDate || undefined,
        to_date: toDate || undefined,
      });
      setOrders(res.data.data || []);
      setMeta(res.data);
    } catch (err) {
      setError(getErrorMessage(err));
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    const timer = setTimeout(() => loadOrders(page), 200);
    return () => clearTimeout(timer);
  }, [page, search, statusFilter, fromDate, toDate]);

  const openOrder = async (id) => {
    try {
      const res = await orderService.get(id);
      setSelectedOrder(res.data);
    } catch (err) {
      setError(getErrorMessage(err));
    }
  };

  return (
    <div>
      <div className="mb-4">
        <h2 className="h4 fw-bold mb-1">Invoice History</h2>
        <p className="text-secondary small mb-0">Search invoices, view details, print PDF copies, and record follow-up payments.</p>
      </div>

      <ErrorAlert message={error} onClose={() => setError('')} />

      <div className="card border-0 shadow-sm mb-3">
        <div className="card-body py-3">
          <div className="row g-2">
            <div className="col-md-4">
              <SearchInput value={search} onChange={(v) => { setPage(1); setSearch(v); }} placeholder="Invoice #, name, email or mobile..." />
            </div>
            <div className="col-md-2">
              <select className="form-select" value={statusFilter} onChange={(e) => { setPage(1); setStatusFilter(e.target.value); }}>
                <option value="">All Status</option>
                <option value="paid">Paid</option>
                <option value="partial">Partial</option>
                <option value="unpaid">Unpaid</option>
              </select>
            </div>
            <div className="col-md-3">
              <input type="date" className="form-control" value={fromDate} onChange={(e) => { setPage(1); setFromDate(e.target.value); }} />
            </div>
            <div className="col-md-3">
              <input type="date" className="form-control" value={toDate} onChange={(e) => { setPage(1); setToDate(e.target.value); }} />
            </div>
          </div>
        </div>
      </div>

      <div className="card border-0 shadow-sm">
        <div className="card-body">
          {loading ? (
            <LoadingSpinner label="Loading invoices..." />
          ) : orders.length === 0 ? (
            <EmptyState title="No invoices found" description="Create your first invoice from the Billing page." />
          ) : (
            <div className="table-responsive">
              <table className="table table-hover align-middle small mb-0">
                <thead className="table-light">
                  <tr>
                    <th>Invoice #</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th className="text-end">Subtotal</th>
                    <th className="text-end">Tax</th>
                    <th className="text-end">Grand Total</th>
                    <th className="text-end">Balance Due</th>
                    <th>Payment</th>
                    <th className="text-end">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  {orders.map((inv) => (
                    <tr key={inv.id}>
                      <td className="fw-semibold text-primary">{inv.order_number}</td>
                      <td>
                        <div className="fw-semibold">{inv.customer?.name}</div>
                        <div className="text-secondary">{inv.customer?.email}</div>
                      </td>
                      <td>{formatDate(inv.invoice_date || inv.created_at)}</td>
                      <td className="text-end">{formatINR(inv.subtotal)}</td>
                      <td className="text-end">{formatINR(inv.tax_amount)}</td>
                      <td className="text-end fw-semibold">{formatINR(inv.grand_total)}</td>
                      <td className={`text-end fw-semibold ${Number(inv.balance_due || 0) > 0 ? 'text-danger' : 'text-secondary'}`}>
                        {formatINR(inv.balance_due)}
                      </td>
                      <td>
                        <span className={`badge ${paymentBadgeClass(inv.payment_status)}`}>{inv.payment_status}</span>
                      </td>
                      <td className="text-end text-nowrap">
                        <button type="button" className="btn btn-sm btn-outline-primary me-1" onClick={() => openOrder(inv.id)}>
                          View
                        </button>
                        <a
                          href={orderService.getPrintUrl(inv.id)}
                          target="_blank"
                          rel="noreferrer"
                          className="btn btn-sm btn-outline-secondary"
                          title="Print / PDF"
                        >
                          <Icon name="printer" size={14} />
                        </a>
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

      <InvoiceModal
        order={selectedOrder}
        businessProfile={businessProfile}
        onClose={() => setSelectedOrder(null)}
        onPaymentRecorded={(updated) => {
          setSelectedOrder(updated);
          loadOrders(page);
        }}
      />
    </div>
  );
}
