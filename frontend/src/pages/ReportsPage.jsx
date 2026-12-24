import { useEffect, useState } from 'react';
import { ErrorAlert, LoadingSpinner, StatCard } from '../components/Common';
import Icon from '../components/Icon';
import SalesChart from '../components/SalesChart';
import { reportService } from '../services/reportService';
import { formatDate, formatINR, getErrorMessage, monthStartISO, todayISO } from '../utils/format';

const TABS = [
  { id: 'daily', label: 'Daily' },
  { id: 'weekly', label: 'Weekly' },
  { id: 'monthly', label: 'Monthly' },
  { id: 'yearly', label: 'Yearly' },
  { id: 'product-sales', label: 'Product Sales' },
  { id: 'customer-sales', label: 'Customer Sales' },
  { id: 'profit', label: 'Profit Report' },
  { id: 'purchase-vs-sales', label: 'Purchase vs Sales' },
  { id: 'stock', label: 'Stock Report' },
  { id: 'payments', label: 'Payments' },
  { id: 'outstanding', label: 'Outstanding' },
];

export default function ReportsPage() {
  const now = new Date();
  const [tab, setTab] = useState('daily');
  const [date, setDate] = useState(todayISO());
  const [weekStart, setWeekStart] = useState(todayISO());
  const [year, setYear] = useState(now.getFullYear());
  const [month, setMonth] = useState(now.getMonth() + 1);
  const [fromDate, setFromDate] = useState(monthStartISO());
  const [toDate, setToDate] = useState(todayISO());

  const [report, setReport] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const loadReport = async () => {
    setLoading(true);
    setError('');
    try {
      let res;
      switch (tab) {
        case 'daily':
          res = await reportService.daily(date);
          break;
        case 'weekly':
          res = await reportService.weekly(weekStart);
          break;
        case 'monthly':
          res = await reportService.monthly(year, month);
          break;
        case 'yearly':
          res = await reportService.yearly(year);
          break;
        case 'product-sales':
          res = await reportService.productSales({ from_date: fromDate, to_date: toDate });
          break;
        case 'customer-sales':
          res = await reportService.customerSales({ from_date: fromDate, to_date: toDate });
          break;
        case 'profit':
          res = await reportService.profit({ from_date: fromDate, to_date: toDate });
          break;
        case 'purchase-vs-sales':
          res = await reportService.purchaseVsSales({ from_date: fromDate, to_date: toDate });
          break;
        case 'stock':
          res = await reportService.stock();
          break;
        case 'payments':
          res = await reportService.payments({ from_date: fromDate, to_date: toDate });
          break;
        case 'outstanding':
          res = await reportService.outstanding();
          break;
        default:
          res = await reportService.daily(date);
      }
      setReport(res.data);
    } catch (err) {
      setError(getErrorMessage(err));
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    loadReport();
  }, [tab]);

  const exportUrl = reportService.getExportUrl(
    tab === 'weekly' || tab === 'monthly' || tab === 'purchase-vs-sales' ? 'yearly' : tab,
    { date, year, month, from_date: fromDate, to_date: toDate }
  );

  return (
    <div>
      <div className="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
          <h2 className="h4 fw-bold mb-1">Sales & Financial Reports</h2>
          <p className="text-secondary small mb-0">Profit is strictly calculated using historical purchase cost vs. selling price (excluding tax).</p>
        </div>
        <div className="d-flex gap-2">
          <button type="button" className="btn btn-outline-secondary btn-sm" onClick={() => window.print()}>
            <Icon name="printer" size={14} className="me-1" /> Print / PDF
          </button>
          <a href={exportUrl} className="btn btn-success btn-sm">
            <Icon name="download" size={14} className="me-1" /> Export Excel (CSV)
          </a>
        </div>
      </div>

      <div className="d-flex flex-wrap gap-1 mb-3 no-print">
        {TABS.map((t) => (
          <button
            key={t.id}
            type="button"
            className={`btn btn-sm ${tab === t.id ? 'btn-primary' : 'btn-outline-secondary'}`}
            onClick={() => setTab(t.id)}
          >
            {t.label}
          </button>
        ))}
      </div>

      <div className="card border-0 shadow-sm mb-3 no-print">
        <div className="card-body py-2">
          <div className="d-flex flex-wrap align-items-center gap-2">
            {tab === 'daily' && (
              <>
                <span className="small fw-semibold">Date:</span>
                <input type="date" className="form-control form-control-sm w-auto" value={date} onChange={(e) => setDate(e.target.value)} />
              </>
            )}
            {tab === 'weekly' && (
              <>
                <span className="small fw-semibold">Week Start:</span>
                <input type="date" className="form-control form-control-sm w-auto" value={weekStart} onChange={(e) => setWeekStart(e.target.value)} />
              </>
            )}
            {tab === 'monthly' && (
              <>
                <span className="small fw-semibold">Month:</span>
                <select className="form-select form-select-sm w-auto" value={month} onChange={(e) => setMonth(Number(e.target.value))}>
                  {['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'].map((m, i) => (
                    <option key={m} value={i + 1}>{m}</option>
                  ))}
                </select>
                <input type="number" className="form-control form-control-sm" style={{ width: 90 }} value={year} onChange={(e) => setYear(Number(e.target.value))} />
              </>
            )}
            {tab === 'yearly' && (
              <>
                <span className="small fw-semibold">Year:</span>
                <input type="number" className="form-control form-control-sm" style={{ width: 100 }} value={year} onChange={(e) => setYear(Number(e.target.value))} />
              </>
            )}
            {['product-sales', 'customer-sales', 'profit', 'purchase-vs-sales', 'payments'].includes(tab) && (
              <>
                <span className="small fw-semibold">From:</span>
                <input type="date" className="form-control form-control-sm w-auto" value={fromDate} onChange={(e) => setFromDate(e.target.value)} />
                <span className="small fw-semibold">To:</span>
                <input type="date" className="form-control form-control-sm w-auto" value={toDate} onChange={(e) => setToDate(e.target.value)} />
              </>
            )}
            {!['stock', 'outstanding'].includes(tab) && (
              <button type="button" className="btn btn-sm btn-primary" onClick={loadReport}>Generate Report</button>
            )}
          </div>
        </div>
      </div>

      <ErrorAlert message={error} onClose={() => setError('')} />

      {loading ? (
        <LoadingSpinner label="Generating report..." />
      ) : report && (
        <div>
          {tab === 'daily' && report.summary && (
            <>
              <div className="row g-3 mb-3">
                <div className="col-md-3 col-6"><StatCard title="Total Sales" value={formatINR(report.summary.total_sales)} icon="receipt" accent="primary" /></div>
                <div className="col-md-3 col-6"><StatCard title="Invoices" value={report.summary.total_invoices} subtitle={`${report.summary.total_items_sold} items sold`} icon="box" accent="info" /></div>
                <div className="col-md-3 col-6"><StatCard title="Tax / Discounts" value={formatINR(report.summary.total_tax)} subtitle={`Discount: ${formatINR(report.summary.total_discounts)}`} icon="chart" accent="warning" /></div>
                <div className="col-md-3 col-6"><StatCard title="Gross Profit" value={formatINR(report.summary.gross_profit)} subtitle={`Collected: ${formatINR(report.summary.amount_collected)}`} icon="pos" accent="success" /></div>
              </div>
              <div className="card border-0 shadow-sm mb-3">
                <div className="card-body">
                  <h6 className="fw-bold mb-2">Payment Method Summary</h6>
                  {report.payment_summary.length === 0 ? <p className="text-secondary small mb-0">No payments on this date.</p> : (
                    <div className="d-flex flex-wrap gap-3 small">
                      {report.payment_summary.map((pm) => (
                        <div key={pm.payment_method} className="border rounded px-3 py-2">
                          <div className="text-secondary text-uppercase">{String(pm.payment_method).replace('_', ' ')}</div>
                          <div className="fw-bold">{formatINR(pm.total)} ({pm.count})</div>
                        </div>
                      ))}
                    </div>
                  )}
                </div>
              </div>
              <div className="card border-0 shadow-sm">
                <div className="card-body table-responsive">
                  <table className="table table-sm align-middle small mb-0">
                    <thead className="table-light"><tr><th>Invoice #</th><th>Customer</th><th className="text-end">Subtotal</th><th className="text-end">Discount</th><th className="text-end">Tax</th><th className="text-end">Total</th><th>Status</th></tr></thead>
                    <tbody>
                      {report.invoices.map((i) => (
                        <tr key={i.id}><td>{i.order_number}</td><td>{i.customer?.name}</td><td className="text-end">{formatINR(i.subtotal)}</td><td className="text-end">{formatINR(i.discount_amount)}</td><td className="text-end">{formatINR(i.tax_amount)}</td><td className="text-end fw-semibold">{formatINR(i.grand_total)}</td><td>{i.payment_status}</td></tr>
                      ))}
                      {report.invoices.length === 0 && <tr><td colSpan="7" className="text-center text-secondary py-3">No invoices on {report.date}.</td></tr>}
                    </tbody>
                  </table>
                </div>
              </div>
            </>
          )}

          {tab === 'weekly' && report.summary && (
            <>
              <div className="row g-3 mb-3">
                <div className="col-md-3 col-6"><StatCard title="Weekly Sales" value={formatINR(report.summary.total_sales)} icon="chart" accent="primary" /></div>
                <div className="col-md-3 col-6"><StatCard title="Invoices" value={report.summary.total_invoices} icon="receipt" accent="info" /></div>
                <div className="col-md-3 col-6"><StatCard title="Items Sold" value={report.summary.total_items_sold} icon="box" accent="warning" /></div>
                <div className="col-md-3 col-6"><StatCard title="Gross Profit" value={formatINR(report.summary.gross_profit)} icon="pos" accent="success" /></div>
              </div>
              <div className="card border-0 shadow-sm mb-3">
                <div className="card-body">
                  <h6 className="fw-bold mb-2">Day-wise Sales ({report.from_date} to {report.to_date})</h6>
                  <SalesChart data={report.day_wise_sales} valueKey="sales" labelKey="label" primaryLabel="Sales" />
                </div>
              </div>
            </>
          )}

          {tab === 'monthly' && report.summary && (
            <>
              <div className="row g-3 mb-3">
                <div className="col-md-3 col-6"><StatCard title="Monthly Revenue" value={formatINR(report.summary.total_revenue)} subtitle={report.month_label} icon="chart" accent="primary" /></div>
                <div className="col-md-3 col-6"><StatCard title="Total Invoices" value={report.summary.total_invoices} subtitle={`${report.summary.total_items_sold} items`} icon="receipt" accent="info" /></div>
                <div className="col-md-3 col-6"><StatCard title="Total Tax" value={formatINR(report.summary.total_tax)} subtitle={`Discount: ${formatINR(report.summary.total_discounts)}`} icon="layers" accent="warning" /></div>
                <div className="col-md-3 col-6"><StatCard title="Gross Profit" value={formatINR(report.summary.gross_profit)} subtitle={`Margin: ${report.summary.profit_margin_percent}%`} icon="pos" accent="success" /></div>
              </div>
              <div className="card border-0 shadow-sm">
                <div className="card-body">
                  <h6 className="fw-bold mb-2">Daily Revenue — {report.month_label}</h6>
                  <SalesChart data={report.day_wise_sales} valueKey="sales" labelKey="label" primaryLabel="Sales" />
                </div>
              </div>
            </>
          )}

          {tab === 'yearly' && report.summary && (
            <>
              <div className="row g-3 mb-3">
                <div className="col-md-3 col-6"><StatCard title={`Annual Revenue (${report.year})`} value={formatINR(report.summary.annual_revenue)} subtitle={`vs Prev Year: ${formatINR(report.summary.previous_year_revenue)}`} icon="chart" accent="primary" /></div>
                <div className="col-md-3 col-6"><StatCard title="YoY Growth" value={`${report.summary.growth_percent}%`} icon="chart" accent={Number(report.summary.growth_percent) >= 0 ? 'success' : 'danger'} /></div>
                <div className="col-md-3 col-6"><StatCard title="Annual Tax" value={formatINR(report.summary.annual_tax)} subtitle={`${report.summary.total_invoices} invoices`} icon="receipt" accent="warning" /></div>
                <div className="col-md-3 col-6"><StatCard title="Annual Profit" value={formatINR(report.summary.gross_profit)} subtitle={`Margin: ${report.summary.profit_margin_percent}%`} icon="pos" accent="success" /></div>
              </div>
              <div className="card border-0 shadow-sm">
                <div className="card-body">
                  <h6 className="fw-bold mb-2">Month-wise Comparison ({report.year} vs {report.year - 1})</h6>
                  <SalesChart
                    data={report.month_wise_comparison}
                    valueKey="current_revenue"
                    compareKey="previous_revenue"
                    labelKey="label"
                    primaryLabel={String(report.year)}
                    compareLabel={String(report.year - 1)}
                  />
                </div>
              </div>
            </>
          )}

          {(tab === 'product-sales' || tab === 'profit') && (
            <>
              {tab === 'profit' && report.summary && (
                <div className="row g-3 mb-3">
                  <div className="col-md-3 col-6"><StatCard title="Revenue (Ex-Tax)" value={formatINR(report.summary.revenue_ex_tax)} icon="receipt" accent="primary" /></div>
                  <div className="col-md-3 col-6"><StatCard title="Cost of Goods" value={formatINR(report.summary.cost_of_goods)} icon="layers" accent="warning" /></div>
                  <div className="col-md-3 col-6"><StatCard title="Gross Profit" value={formatINR(report.summary.gross_profit)} icon="pos" accent="success" /></div>
                  <div className="col-md-3 col-6"><StatCard title="Profit Margin" value={`${report.summary.profit_margin_percent}%`} subtitle={`Tax: ${formatINR(report.summary.tax_total)}`} icon="chart" accent="info" /></div>
                </div>
              )}
              <div className="card border-0 shadow-sm">
                <div className="card-body table-responsive">
                  <table className="table table-sm align-middle small mb-0">
                    <thead className="table-light"><tr><th>Product</th><th>SKU</th><th className="text-end">Qty</th><th className="text-end">Rev (Ex-Tax)</th><th className="text-end">Cost</th><th className="text-end">Tax</th><th className="text-end">Profit</th><th className="text-end">Margin</th></tr></thead>
                    <tbody>
                      {(report.rows || report.by_product || []).map((r) => (
                        <tr key={r.product_id}>
                          <td className="fw-semibold">{r.product_name}</td>
                          <td>{r.product_code}</td>
                          <td className="text-end">{r.quantity_sold}</td>
                          <td className="text-end">{formatINR(r.revenue_ex_tax)}</td>
                          <td className="text-end">{formatINR(r.cost_total)}</td>
                          <td className="text-end">{formatINR(r.tax_total)}</td>
                          <td className={`text-end fw-semibold ${Number(r.profit) >= 0 ? 'text-success' : 'text-danger'}`}>{formatINR(r.profit)}</td>
                          <td className="text-end">{r.margin_percent}%</td>
                        </tr>
                      ))}
                      {(report.rows || report.by_product || []).length === 0 && <tr><td colSpan="8" className="text-center text-secondary py-3">No sales data in selected range.</td></tr>}
                    </tbody>
                  </table>
                </div>
              </div>
            </>
          )}

          {tab === 'customer-sales' && (
            <div className="card border-0 shadow-sm">
              <div className="card-body table-responsive">
                <table className="table table-sm align-middle small mb-0">
                  <thead className="table-light"><tr><th>Customer</th><th>Contact</th><th className="text-end">Invoices</th><th className="text-end">Total Purchase</th><th className="text-end">Paid</th><th className="text-end">Balance Due</th></tr></thead>
                  <tbody>
                    {(report.rows || []).map((r) => (
                      <tr key={r.customer_id}><td className="fw-semibold">{r.customer_name}</td><td>{r.customer_email}<div className="text-secondary">{r.customer_mobile || ''}</div></td><td className="text-end">{r.invoice_count}</td><td className="text-end fw-semibold">{formatINR(r.total_purchase)}</td><td className="text-end text-success">{formatINR(r.total_paid)}</td><td className="text-end text-danger">{formatINR(r.balance_due)}</td></tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </div>
          )}

          {tab === 'purchase-vs-sales' && report.summary && (
            <div className="row g-3">
              <div className="col-md-3 col-6"><StatCard title="Purchases (Stock In)" value={formatINR(report.summary.purchase_total)} subtitle={`${report.summary.units_purchased} units`} icon="layers" accent="warning" /></div>
              <div className="col-md-3 col-6"><StatCard title="Sales (Ex-Tax)" value={formatINR(report.summary.sales_ex_tax)} subtitle={`${report.summary.units_sold} units sold`} icon="receipt" accent="primary" /></div>
              <div className="col-md-3 col-6"><StatCard title="Gross Profit (COGS)" value={formatINR(report.summary.gross_profit)} subtitle={`COGS: ${formatINR(report.summary.cost_of_goods_sold)}`} icon="pos" accent="success" /></div>
              <div className="col-md-3 col-6"><StatCard title="Cashflow Diff" value={formatINR(report.summary.net_cashflow_difference)} subtitle="Sales ex-tax minus purchases" icon="chart" accent="info" /></div>
            </div>
          )}

          {tab === 'stock' && report.summary && (
            <>
              <div className="row g-3 mb-3">
                <div className="col-md-3 col-6"><StatCard title="Products" value={report.summary.total_products} subtitle={`${report.summary.total_units} total units`} icon="box" accent="primary" /></div>
                <div className="col-md-3 col-6"><StatCard title="Cost Value" value={formatINR(report.summary.total_cost_value)} icon="layers" accent="warning" /></div>
                <div className="col-md-3 col-6"><StatCard title="Retail Value" value={formatINR(report.summary.total_retail_value)} icon="receipt" accent="info" /></div>
                <div className="col-md-3 col-6"><StatCard title="Potential Profit" value={formatINR(report.summary.potential_profit)} icon="pos" accent="success" /></div>
              </div>
              <div className="card border-0 shadow-sm">
                <div className="card-body table-responsive">
                  <table className="table table-sm align-middle small mb-0">
                    <thead className="table-light"><tr><th>Product</th><th>Category</th><th className="text-end">Stock</th><th className="text-end">Cost Value</th><th className="text-end">Retail Value</th></tr></thead>
                    <tbody>
                      {(report.rows || []).map((r) => (
                        <tr key={r.id}><td><strong>{r.name}</strong> <span className="text-secondary">({r.code})</span></td><td>{r.category || '—'}</td><td className="text-end">{r.is_low_stock ? <span className="badge bg-danger">{r.stock_on_hand}</span> : r.stock_on_hand} {r.unit_of_measure}</td><td className="text-end">{formatINR(r.cost_value)}</td><td className="text-end">{formatINR(r.retail_value)}</td></tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </div>
            </>
          )}

          {tab === 'payments' && (
            <>
              <div className="alert alert-info small fw-semibold">Total Collected: {formatINR(report.total_collected || 0)}</div>
              <div className="card border-0 shadow-sm">
                <div className="card-body table-responsive">
                  <table className="table table-sm align-middle small mb-0">
                    <thead className="table-light"><tr><th>Date</th><th>Invoice #</th><th>Customer</th><th>Method</th><th>Ref #</th><th className="text-end">Amount</th></tr></thead>
                    <tbody>
                      {(report.payments || []).map((p) => (
                        <tr key={p.id}><td>{formatDate(p.payment_date)}</td><td>{p.order?.order_number}</td><td>{p.customer?.name}</td><td className="text-uppercase">{String(p.payment_method).replace('_', ' ')}</td><td>{p.reference_number || '—'}</td><td className="text-end fw-semibold text-success">{formatINR(p.amount)}</td></tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </div>
            </>
          )}

          {tab === 'outstanding' && (
            <>
              <div className="row g-3 mb-3">
                <div className="col-md-4"><StatCard title="Total Outstanding" value={formatINR(report.total_outstanding || 0)} icon="alert" accent="danger" /></div>
                <div className="col-md-4"><StatCard title="Unpaid / Partial Bills" value={report.unpaid_invoice_count || 0} icon="receipt" accent="warning" /></div>
              </div>
              <div className="card border-0 shadow-sm">
                <div className="card-body table-responsive">
                  <table className="table table-sm align-middle small mb-0">
                    <thead className="table-light"><tr><th>Invoice #</th><th>Customer</th><th>Mobile</th><th className="text-end">Grand Total</th><th className="text-end">Paid</th><th className="text-end">Balance Due</th></tr></thead>
                    <tbody>
                      {(report.invoices || []).map((inv) => (
                        <tr key={inv.id}><td className="fw-semibold">{inv.order_number}</td><td>{inv.customer?.name}</td><td>{inv.customer?.mobile || '—'}</td><td className="text-end">{formatINR(inv.grand_total)}</td><td className="text-end text-success">{formatINR(inv.amount_paid)}</td><td className="text-end fw-bold text-danger">{formatINR(inv.balance_due)}</td></tr>
                      ))}
                      {(report.invoices || []).length === 0 && <tr><td colSpan="6" className="text-center text-success py-3">All invoices are fully paid!</td></tr>}
                    </tbody>
                  </table>
                </div>
              </div>
            </>
          )}
        </div>
      )}
    </div>
  );
}
