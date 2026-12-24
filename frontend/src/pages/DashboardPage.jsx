import { useEffect, useState } from 'react';
import { ErrorAlert, LoadingSpinner, StatCard } from '../components/Common';
import InvoiceModal from '../components/InvoiceModal';
import SalesChart from '../components/SalesChart';
import { orderService } from '../services/orderService';
import { reportService } from '../services/reportService';
import { formatDate, formatINR, getErrorMessage, paymentBadgeClass } from '../utils/format';
import { useRouter } from '../utils/router';

export default function DashboardPage({ businessProfile, onLowStockCountChange }) {
  const { navigate } = useRouter();
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [selectedOrder, setSelectedOrder] = useState(null);

  const load = async () => {
    setLoading(true);
    setError('');
    try {
      const res = await reportService.dashboard();
      setData(res.data);
      if (onLowStockCountChange) onLowStockCountChange(res.data.low_stock_count || 0);
    } catch (err) {
      setError(getErrorMessage(err, 'Unable to load dashboard summary. Check Laravel API server.'));
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    load();
  }, []);

  const openInvoice = async (id) => {
    try {
      const res = await orderService.get(id);
      setSelectedOrder(res.data);
    } catch (err) {
      setError(getErrorMessage(err));
    }
  };

  if (loading) return <LoadingSpinner label="Loading dashboard..." />;

  return (
    <div>
      <div className="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
          <h2 className="h4 fw-bold mb-1">Dashboard</h2>
          <p className="text-secondary small mb-0">Live overview of sales, profit, inventory, and invoices.</p>
        </div>
        <div className="d-flex gap-2">
          <button type="button" className="btn btn-outline-secondary btn-sm" onClick={load}>Refresh</button>
          <button type="button" className="btn btn-primary btn-sm" onClick={() => navigate('/billing')}>+ Create Invoice</button>
        </div>
      </div>

      <ErrorAlert message={error} onClose={() => setError('')} />

      {data && (
        <>
          <div className="row g-3 mb-3">
            <div className="col-xl-3 col-md-6">
              <StatCard title="Today's Sales" value={formatINR(data.today_sales)} subtitle="Completed invoices today" icon="receipt" accent="primary" />
            </div>
            <div className="col-xl-3 col-md-6">
              <StatCard title="This Week's Sales" value={formatINR(data.week_sales)} subtitle="Current week revenue" icon="chart" accent="info" />
            </div>
            <div className="col-xl-3 col-md-6">
              <StatCard title="This Month's Sales" value={formatINR(data.month_sales)} subtitle={`Est. Profit: ${formatINR(data.month_profit)}`} icon="pos" accent="success" />
            </div>
            <div className="col-xl-3 col-md-6">
              <StatCard title="This Year's Sales" value={formatINR(data.year_sales)} subtitle={`Outstanding: ${formatINR(data.total_outstanding)}`} icon="chart" accent="warning" />
            </div>
          </div>

          <div className="row g-3 mb-4">
            <div className="col-xl-3 col-md-6">
              <StatCard title="Total Products" value={data.total_products} subtitle="Active items" icon="box" accent="primary" />
            </div>
            <div className="col-xl-3 col-md-6">
              <StatCard title="Total Customers" value={data.total_customers} subtitle="Registered accounts" icon="users" accent="info" />
            </div>
            <div className="col-xl-3 col-md-6">
              <StatCard title="Total Invoices" value={data.total_invoices} subtitle="All completed bills" icon="receipt" accent="success" />
            </div>
            <div className="col-xl-3 col-md-6">
              <StatCard title="Low Stock Items" value={data.low_stock_count} subtitle="Below threshold" icon="alert" accent="danger" />
            </div>
          </div>

          <div className="row g-3 mb-4">
            <div className="col-lg-8">
              <div className="card border-0 shadow-sm h-100">
                <div className="card-body">
                  <div className="d-flex justify-content-between align-items-center mb-3">
                    <h6 className="fw-bold mb-0">Sales Trend (Last 14 Days)</h6>
                    <button type="button" className="btn btn-link btn-sm p-0" onClick={() => navigate('/reports')}>View Reports</button>
                  </div>
                  <SalesChart data={data.sales_chart || []} valueKey="total" labelKey="label" primaryLabel="Sales" />
                </div>
              </div>
            </div>

            <div className="col-lg-4">
              <div className="card border-0 shadow-sm h-100">
                <div className="card-body">
                  <h6 className="fw-bold mb-3">Top Selling Products</h6>
                  {(!data.top_products || data.top_products.length === 0) ? (
                    <p className="text-secondary small mb-0">No sales yet. Create your first invoice to see top products.</p>
                  ) : (
                    <ul className="list-group list-group-flush small">
                      {data.top_products.map((p) => (
                        <li key={p.product_id} className="list-group-item px-0 d-flex justify-content-between align-items-center gap-2">
                          <div className="overflow-hidden">
                            <div className="fw-semibold text-truncate">{p.product_name}</div>
                            <div className="text-secondary">{p.product_code} · {p.total_quantity} sold</div>
                          </div>
                          <div className="text-end text-nowrap">
                            <div className="fw-semibold">{formatINR(p.total_revenue)}</div>
                            <div className="text-success" style={{ fontSize: 11 }}>Profit: {formatINR(p.total_profit)}</div>
                          </div>
                        </li>
                      ))}
                    </ul>
                  )}
                </div>
              </div>
            </div>
          </div>

          <div className="row g-3">
            <div className="col-lg-7">
              <div className="card border-0 shadow-sm h-100">
                <div className="card-body">
                  <div className="d-flex justify-content-between align-items-center mb-3">
                    <h6 className="fw-bold mb-0">Recent Invoices</h6>
                    <button type="button" className="btn btn-link btn-sm p-0" onClick={() => navigate('/invoices')}>View All</button>
                  </div>
                  {(!data.recent_invoices || data.recent_invoices.length === 0) ? (
                    <p className="text-secondary small mb-0">No invoices generated yet.</p>
                  ) : (
                    <div className="table-responsive">
                      <table className="table table-hover align-middle small mb-0">
                        <thead className="table-light">
                          <tr>
                            <th>Invoice #</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th className="text-end">Total</th>
                            <th>Status</th>
                          </tr>
                        </thead>
                        <tbody>
                          {data.recent_invoices.map((inv) => (
                            <tr key={inv.id} style={{ cursor: 'pointer' }} onClick={() => openInvoice(inv.id)}>
                              <td className="fw-semibold text-primary">{inv.order_number}</td>
                              <td>{inv.customer?.name || '—'}</td>
                              <td>{formatDate(inv.invoice_date || inv.created_at)}</td>
                              <td className="text-end fw-semibold">{formatINR(inv.grand_total)}</td>
                              <td><span className={`badge ${paymentBadgeClass(inv.payment_status)}`}>{inv.payment_status}</span></td>
                            </tr>
                          ))}
                        </tbody>
                      </table>
                    </div>
                  )}
                </div>
              </div>
            </div>

            <div className="col-lg-5">
              <div className="card border-0 shadow-sm h-100">
                <div className="card-body">
                  <div className="d-flex justify-content-between align-items-center mb-3">
                    <h6 className="fw-bold mb-0">Low Stock Alerts</h6>
                    <button type="button" className="btn btn-link btn-sm p-0" onClick={() => navigate('/inventory')}>Manage Stock</button>
                  </div>
                  {(!data.low_stock_items || data.low_stock_items.length === 0) ? (
                    <div className="alert alert-success small mb-0">All products are sufficiently stocked.</div>
                  ) : (
                    <div className="table-responsive">
                      <table className="table align-middle small mb-0">
                        <thead className="table-light">
                          <tr>
                            <th>Product</th>
                            <th className="text-end">Stock</th>
                            <th className="text-end">Min</th>
                          </tr>
                        </thead>
                        <tbody>
                          {data.low_stock_items.map((item) => (
                            <tr key={item.id}>
                              <td>
                                <div className="fw-semibold">{item.name}</div>
                                <div className="text-secondary">{item.code}</div>
                              </td>
                              <td className="text-end"><span className="badge bg-danger">{item.stock_on_hand}</span></td>
                              <td className="text-end text-secondary">{item.low_stock_threshold}</td>
                            </tr>
                          ))}
                        </tbody>
                      </table>
                    </div>
                  )}
                </div>
              </div>
            </div>
          </div>
        </>
      )}

      <InvoiceModal
        order={selectedOrder}
        businessProfile={businessProfile}
        onClose={() => setSelectedOrder(null)}
        onPaymentRecorded={(updated) => {
          setSelectedOrder(updated);
          load();
        }}
      />
    </div>
  );
}
