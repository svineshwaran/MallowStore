import { useState } from 'react';
import { orderService } from '../services/orderService';
import { formatDate, formatINR, getErrorMessage, paymentBadgeClass, todayISO } from '../utils/format';
import { ErrorAlert, SuccessAlert } from './Common';
import Icon from './Icon';

export default function InvoiceModal({ order, businessProfile, onClose, onPaymentRecorded }) {
  const [payAmount, setPayAmount] = useState(order ? String(order.balance_due || '') : '');
  const [payMethod, setPayMethod] = useState('upi');
  const [payRef, setPayRef] = useState('');
  const [payDate, setPayDate] = useState(todayISO());
  const [payNote, setPayNote] = useState('');
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');

  if (!order) return null;

  const shop = order.business_profile_snapshot || businessProfile || {};
  const balanceDue = Number(order.balance_due || 0);

  const handleRecordPayment = async (e) => {
    e.preventDefault();
    setSaving(true);
    setError('');
    setSuccess('');
    try {
      const res = await orderService.recordPayment(order.id, {
        amount: Number(payAmount),
        payment_method: payMethod,
        payment_date: payDate,
        reference_number: payRef || null,
        note: payNote || null,
      });
      setSuccess('Payment recorded successfully.');
      setPayRef('');
      setPayNote('');
      setPayAmount(String(res.data.balance_due || ''));
      if (onPaymentRecorded) onPaymentRecorded(res.data);
    } catch (err) {
      setError(getErrorMessage(err));
    } finally {
      setSaving(false);
    }
  };

  return (
    <div className="modal d-block app-modal-backdrop" tabIndex="-1" role="dialog">
      <div className="modal-dialog modal-xl modal-dialog-scrollable">
        <div className="modal-content border-0 shadow-lg">
          <div className="modal-header justify-content-between align-items-center gap-3 no-print">
            <div className="d-flex align-items-center gap-2 flex-wrap">
              <h5 className="modal-title fw-bold mb-0">Invoice {order.order_number}</h5>
              <span className={`badge ${paymentBadgeClass(order.payment_status)}`}>
                {String(order.payment_status || 'paid').toUpperCase()}
              </span>
            </div>
            <div className="d-flex align-items-center gap-2 ms-auto flex-shrink-0">
              <a
                href={orderService.getPrintUrl(order.id)}
                target="_blank"
                rel="noreferrer"
                className="btn btn-sm btn-outline-primary d-flex align-items-center gap-1"
              >
                <Icon name="printer" size={15} /> Print / PDF
              </a>
              <button type="button" className="btn-close m-0" onClick={onClose} aria-label="Close" />
            </div>
          </div>

          <div className="modal-body p-4">
            <div className="d-flex flex-wrap justify-content-between gap-3 border-bottom pb-3 mb-3">
              <div>
                <h4 className="fw-bold mb-1 text-dark">{shop.business_name || 'MallowStore'}</h4>
                <div className="small text-secondary">
                  {shop.address && <div>{shop.address}</div>}
                  <div>{[shop.city, shop.state, shop.pincode].filter(Boolean).join(', ')}</div>
                  {(shop.mobile || shop.email) && (
                    <div>{[shop.mobile ? `Mob: ${shop.mobile}` : '', shop.email].filter(Boolean).join(' | ')}</div>
                  )}
                  {shop.gst_number && <div className="fw-semibold text-dark">GSTIN: {shop.gst_number}</div>}
                </div>
              </div>
              <div className="text-md-end small">
                <div className="fw-bold text-primary fs-6">TAX INVOICE</div>
                <div><strong>Invoice #:</strong> {order.order_number}</div>
                <div><strong>Date:</strong> {formatDate(order.invoice_date || order.created_at)}</div>
                <div><strong>Method:</strong> {String(order.payment_method || 'cash').replace('_', ' ').toUpperCase()}</div>
              </div>
            </div>

            <div className="bg-light rounded p-3 mb-3 small">
              <div className="fw-bold mb-1">Bill To:</div>
              <div className="fw-semibold">{order.customer?.name}</div>
              <div>{order.customer?.email}{order.customer?.mobile ? ` | ${order.customer.mobile}` : ''}</div>
              {order.customer?.address && <div>{order.customer.address}</div>}
              {order.customer?.gst_number && <div>GSTIN: {order.customer.gst_number}</div>}
            </div>

            <div className="table-responsive">
              <table className="table table-bordered align-middle small">
                <thead className="table-light">
                  <tr>
                    <th>#</th>
                    <th>Item</th>
                    <th className="text-end">Qty</th>
                    <th className="text-end">Rate</th>
                    <th className="text-end">Discount</th>
                    <th className="text-end">Tax</th>
                    <th className="text-end">Total</th>
                  </tr>
                </thead>
                <tbody>
                  {(order.items || []).map((item, idx) => (
                    <tr key={item.id || idx}>
                      <td>{idx + 1}</td>
                      <td>
                        <div className="fw-semibold">{item.product_name || item.product?.name}</div>
                        <div className="text-secondary">{item.product_code || item.product?.code}</div>
                      </td>
                      <td className="text-end">{item.quantity} {item.unit_of_measure || ''}</td>
                      <td className="text-end">{formatINR(item.unit_price)}</td>
                      <td className="text-end">{formatINR(item.discount_amount || 0)}</td>
                      <td className="text-end">
                        {formatINR(item.tax_amount)}
                        <div className="text-secondary">{Number(item.tax_percentage || 0).toFixed(2)}%</div>
                      </td>
                      <td className="text-end fw-semibold">{formatINR(item.total)}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>

            <div className="row g-3 mt-1">
              <div className="col-md-6">
                {order.payments && order.payments.length > 0 && (
                  <div className="border rounded p-3">
                    <div className="fw-semibold small mb-2">Payment History</div>
                    <ul className="list-unstyled mb-0 small">
                      {order.payments.map((p) => (
                        <li key={p.id} className="d-flex justify-content-between border-bottom py-1">
                          <span>
                            {formatDate(p.payment_date)} · {String(p.payment_method).replace('_', ' ').toUpperCase()}
                            {p.reference_number ? ` (${p.reference_number})` : ''}
                          </span>
                          <strong className="text-success">{formatINR(p.amount)}</strong>
                        </li>
                      ))}
                    </ul>
                  </div>
                )}

                {balanceDue > 0 && (
                  <form onSubmit={handleRecordPayment} className="border rounded p-3 mt-3 bg-light no-print">
                    <div className="fw-semibold small mb-2">Record Follow-up Payment</div>
                    <ErrorAlert message={error} onClose={() => setError('')} />
                    <SuccessAlert message={success} onClose={() => setSuccess('')} />
                    <div className="row g-2">
                      <div className="col-6">
                        <label className="form-label small mb-1">Amount (₹)</label>
                        <input
                          type="number"
                          step="0.01"
                          min="0.01"
                          max={balanceDue}
                          className="form-control form-control-sm"
                          value={payAmount}
                          onChange={(e) => setPayAmount(e.target.value)}
                          required
                        />
                      </div>
                      <div className="col-6">
                        <label className="form-label small mb-1">Method</label>
                        <select className="form-select form-select-sm" value={payMethod} onChange={(e) => setPayMethod(e.target.value)}>
                          <option value="cash">Cash</option>
                          <option value="upi">UPI</option>
                          <option value="card">Card</option>
                          <option value="bank_transfer">Bank Transfer</option>
                        </select>
                      </div>
                      <div className="col-6">
                        <label className="form-label small mb-1">Date</label>
                        <input type="date" className="form-control form-control-sm" value={payDate} onChange={(e) => setPayDate(e.target.value)} />
                      </div>
                      <div className="col-6">
                        <label className="form-label small mb-1">Ref #</label>
                        <input type="text" className="form-control form-control-sm" value={payRef} onChange={(e) => setPayRef(e.target.value)} placeholder="UPI / Txn ID" />
                      </div>
                      <div className="col-12">
                        <button type="submit" className="btn btn-sm btn-success w-100" disabled={saving}>
                          {saving ? 'Recording...' : 'Save Payment'}
                        </button>
                      </div>
                    </div>
                  </form>
                )}
              </div>

              <div className="col-md-6">
                <table className="table table-sm mb-0 small ms-md-auto" style={{ maxWidth: 320 }}>
                  <tbody>
                    <tr>
                      <td className="text-secondary">Subtotal</td>
                      <td className="text-end">{formatINR(order.subtotal)}</td>
                    </tr>
                    {Number(order.discount_amount || 0) > 0 && (
                      <tr>
                        <td className="text-secondary">Discount</td>
                        <td className="text-end text-danger">-{formatINR(order.discount_amount)}</td>
                      </tr>
                    )}
                    <tr>
                      <td className="text-secondary">Tax (GST)</td>
                      <td className="text-end">{formatINR(order.tax_amount)}</td>
                    </tr>
                    <tr className="fw-bold fs-6 border-top">
                      <td>Grand Total</td>
                      <td className="text-end">{formatINR(order.grand_total)}</td>
                    </tr>
                    <tr>
                      <td className="text-secondary">Amount Paid</td>
                      <td className="text-end text-success">{formatINR(order.amount_paid)}</td>
                    </tr>
                    <tr className="fw-bold">
                      <td className={balanceDue > 0 ? 'text-danger' : 'text-secondary'}>Balance Due</td>
                      <td className={`text-end ${balanceDue > 0 ? 'text-danger' : ''}`}>{formatINR(order.balance_due)}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>

            {shop.invoice_footer_text && (
              <div className="text-center text-secondary small border-top mt-4 pt-3">
                {shop.invoice_footer_text}
              </div>
            )}
          </div>
        </div>
      </div>
    </div>
  );
}
