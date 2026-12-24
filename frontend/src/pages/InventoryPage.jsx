import { useEffect, useState } from 'react';
import {
  EmptyState,
  ErrorAlert,
  LoadingSpinner,
  Pagination,
  SuccessAlert,
} from '../components/Common';
import { inventoryService } from '../services/inventoryService';
import { productService } from '../services/productService';
import { formatDate, formatINR, getErrorMessage, movementBadgeClass } from '../utils/format';

export default function InventoryPage({ onLowStockCountChange }) {
  const [tab, setTab] = useState('low-stock');
  const [threshold, setThreshold] = useState('10');
  const [lowStock, setLowStock] = useState([]);
  const [movements, setMovements] = useState([]);
  const [movementsMeta, setMovementsMeta] = useState(null);
  const [movementsPage, setMovementsPage] = useState(1);
  const [products, setProducts] = useState([]);

  const [typeFilter, setTypeFilter] = useState('');
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');

  const [showAdjustModal, setShowAdjustModal] = useState(false);
  const [adjustForm, setAdjustForm] = useState({
    product_id: '',
    type: 'purchase_in',
    quantity: '',
    unit_cost: '',
    note: '',
  });
  const [saving, setSaving] = useState(false);

  const loadLowStock = async (t = threshold) => {
    setLoading(true);
    setError('');
    try {
      const res = await inventoryService.lowStock(t);
      setLowStock(res.data || []);
      if (onLowStockCountChange && t === '10') onLowStockCountChange(res.total || 0);
    } catch (err) {
      setError(getErrorMessage(err));
    } finally {
      setLoading(false);
    }
  };

  const loadMovements = async (targetPage = movementsPage) => {
    setLoading(true);
    setError('');
    try {
      const res = await inventoryService.movements({
        page: targetPage,
        type: typeFilter || undefined,
      });
      setMovements(res.data.data || []);
      setMovementsMeta(res.data);
    } catch (err) {
      setError(getErrorMessage(err));
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    productService.list({ per_page: 100 }).then((res) => setProducts(res.data.data || [])).catch(() => {});
  }, []);

  useEffect(() => {
    if (tab === 'low-stock') loadLowStock();
    else loadMovements(movementsPage);
  }, [tab, movementsPage, typeFilter]);

  const handleAdjust = async (e) => {
    e.preventDefault();
    setSaving(true);
    setError('');
    setSuccess('');
    try {
      await inventoryService.adjust({
        product_id: Number(adjustForm.product_id),
        type: adjustForm.type,
        quantity: Number(adjustForm.quantity),
        unit_cost: adjustForm.unit_cost !== '' ? Number(adjustForm.unit_cost) : undefined,
        note: adjustForm.note || null,
      });
      setSuccess('Stock adjusted and recorded in movement history.');
      setShowAdjustModal(false);
      setAdjustForm({ product_id: '', type: 'purchase_in', quantity: '', unit_cost: '', note: '' });
      if (tab === 'low-stock') loadLowStock();
      else loadMovements(1);
    } catch (err) {
      setError(getErrorMessage(err));
    } finally {
      setSaving(false);
    }
  };

  return (
    <div>
      <div className="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
          <h2 className="h4 fw-bold mb-1">Inventory & Stock History</h2>
          <p className="text-secondary small mb-0">Monitor low-stock alerts, record stock adjustments, and audit every movement.</p>
        </div>
        <button type="button" className="btn btn-primary btn-sm" onClick={() => setShowAdjustModal(true)}>+ Adjust Stock</button>
      </div>

      <ErrorAlert message={error} onClose={() => setError('')} />
      <SuccessAlert message={success} onClose={() => setSuccess('')} />

      <ul className="nav nav-tabs mb-3">
        <li className="nav-item">
          <button type="button" className={`nav-link ${tab === 'low-stock' ? 'active fw-semibold' : ''}`} onClick={() => setTab('low-stock')}>
            Low Stock Alerts
          </button>
        </li>
        <li className="nav-item">
          <button type="button" className={`nav-link ${tab === 'movements' ? 'active fw-semibold' : ''}`} onClick={() => setTab('movements')}>
            Stock Movement History
          </button>
        </li>
      </ul>

      {tab === 'low-stock' && (
        <div className="card border-0 shadow-sm">
          <div className="card-body">
            <div className="d-flex flex-wrap align-items-center gap-2 mb-3">
              <label className="small fw-semibold mb-0">Low-Stock Threshold:</label>
              <input
                type="number"
                min="0"
                className="form-control form-control-sm"
                style={{ width: 100 }}
                value={threshold}
                onChange={(e) => setThreshold(e.target.value)}
              />
              <button type="button" className="btn btn-sm btn-outline-primary" onClick={() => loadLowStock(threshold)}>Apply</button>
              <button type="button" className="btn btn-sm btn-outline-secondary" onClick={() => { setThreshold(''); loadLowStock(''); }}>
                Use Item Thresholds
              </button>
            </div>

            {loading ? (
              <LoadingSpinner label="Checking stock levels..." />
            ) : lowStock.length === 0 ? (
              <div className="alert alert-success small mb-0">No products are below the selected low-stock threshold.</div>
            ) : (
              <div className="table-responsive">
                <table className="table table-hover align-middle small mb-0">
                  <thead className="table-light">
                    <tr>
                      <th>Product</th>
                      <th>SKU</th>
                      <th>Category</th>
                      <th className="text-end">Available</th>
                      <th className="text-end">Item Threshold</th>
                      <th className="text-end">Action</th>
                    </tr>
                  </thead>
                  <tbody>
                    {lowStock.map((p) => (
                      <tr key={p.id}>
                        <td className="fw-semibold">{p.name}</td>
                        <td>{p.code}</td>
                        <td>{p.category?.name || '—'}</td>
                        <td className="text-end"><span className="badge bg-danger">{p.stock_on_hand} {p.unit_of_measure}</span></td>
                        <td className="text-end text-secondary">{p.low_stock_threshold}</td>
                        <td className="text-end">
                          <button
                            type="button"
                            className="btn btn-sm btn-outline-success"
                            onClick={() => {
                              setAdjustForm({
                                product_id: String(p.id),
                                type: 'purchase_in',
                                quantity: '10',
                                unit_cost: String(p.purchase_price || ''),
                                note: 'Restock low inventory',
                              });
                              setShowAdjustModal(true);
                            }}
                          >
                            Restock
                          </button>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </div>
        </div>
      )}

      {tab === 'movements' && (
        <div className="card border-0 shadow-sm">
          <div className="card-body">
            <div className="d-flex flex-wrap align-items-center gap-2 mb-3">
              <label className="small fw-semibold mb-0">Filter Type:</label>
              <select className="form-select form-select-sm w-auto" value={typeFilter} onChange={(e) => { setMovementsPage(1); setTypeFilter(e.target.value); }}>
                <option value="">All Movements</option>
                <option value="opening">Opening Stock</option>
                <option value="purchase_in">Purchase In</option>
                <option value="sale">Sale</option>
                <option value="adjustment_in">Adjustment In</option>
                <option value="adjustment_out">Adjustment Out</option>
                <option value="return">Return</option>
              </select>
            </div>

            {loading ? (
              <LoadingSpinner label="Loading stock movements..." />
            ) : movements.length === 0 ? (
              <EmptyState title="No stock movements recorded yet" />
            ) : (
              <div className="table-responsive">
                <table className="table table-hover align-middle small mb-0">
                  <thead className="table-light">
                    <tr>
                      <th>Date</th>
                      <th>Product</th>
                      <th>Type</th>
                      <th className="text-end">Change</th>
                      <th className="text-end">Before → After</th>
                      <th className="text-end">Unit Cost</th>
                      <th>Note</th>
                    </tr>
                  </thead>
                  <tbody>
                    {movements.map((m) => (
                      <tr key={m.id}>
                        <td>{formatDate(m.created_at)}</td>
                        <td>
                          <div className="fw-semibold">{m.product?.name}</div>
                          <div className="text-secondary">{m.product?.code}</div>
                        </td>
                        <td><span className={`badge ${movementBadgeClass(m.type)}`}>{String(m.type).replace('_', ' ')}</span></td>
                        <td className={`text-end fw-bold ${m.quantity_change > 0 ? 'text-success' : 'text-danger'}`}>
                          {m.quantity_change > 0 ? `+${m.quantity_change}` : m.quantity_change}
                        </td>
                        <td className="text-end text-secondary">{m.stock_before} → <strong>{m.stock_after}</strong></td>
                        <td className="text-end">{m.unit_cost ? formatINR(m.unit_cost) : '—'}</td>
                        <td className="text-secondary">{m.note || '—'}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
            <Pagination meta={movementsMeta} onPageChange={setMovementsPage} />
          </div>
        </div>
      )}

      {showAdjustModal && (
        <div className="modal d-block app-modal-backdrop" tabIndex="-1">
          <div className="modal-dialog modal-dialog-centered">
            <form onSubmit={handleAdjust} className="modal-content border-0 shadow">
              <div className="modal-header">
                <h5 className="modal-title fw-bold">Adjust Stock</h5>
                <button type="button" className="btn-close" onClick={() => setShowAdjustModal(false)} />
              </div>
              <div className="modal-body">
                <div className="mb-3">
                  <label className="form-label small fw-semibold">Product *</label>
                  <select className="form-select" value={adjustForm.product_id} onChange={(e) => setAdjustForm({ ...adjustForm, product_id: e.target.value })} required>
                    <option value="">Select product...</option>
                    {products.map((p) => (
                      <option key={p.id} value={p.id}>{p.name} ({p.code}) — {p.stock_on_hand} left</option>
                    ))}
                  </select>
                </div>
                <div className="row g-2 mb-3">
                  <div className="col-6">
                    <label className="form-label small fw-semibold">Movement Type *</label>
                    <select className="form-select" value={adjustForm.type} onChange={(e) => setAdjustForm({ ...adjustForm, type: e.target.value })}>
                      <option value="purchase_in">Purchase In (+)</option>
                      <option value="adjustment_in">Adjustment In (+)</option>
                      <option value="return">Customer Return (+)</option>
                      <option value="adjustment_out">Adjustment Out (-)</option>
                    </select>
                  </div>
                  <div className="col-6">
                    <label className="form-label small fw-semibold">Quantity *</label>
                    <input type="number" min="1" className="form-control" value={adjustForm.quantity} onChange={(e) => setAdjustForm({ ...adjustForm, quantity: e.target.value })} required />
                  </div>
                </div>
                <div className="mb-3">
                  <label className="form-label small fw-semibold">Unit Cost (₹, optional)</label>
                  <input type="number" step="0.01" min="0" className="form-control" value={adjustForm.unit_cost} onChange={(e) => setAdjustForm({ ...adjustForm, unit_cost: e.target.value })} />
                </div>
                <div>
                  <label className="form-label small fw-semibold">Reason / Note</label>
                  <textarea rows="2" className="form-control" value={adjustForm.note} onChange={(e) => setAdjustForm({ ...adjustForm, note: e.target.value })} placeholder="e.g., Supplier invoice #123 / Damaged stock" />
                </div>
              </div>
              <div className="modal-footer">
                <button type="button" className="btn btn-light" onClick={() => setShowAdjustModal(false)}>Cancel</button>
                <button type="submit" className="btn btn-primary" disabled={saving}>
                  {saving ? 'Saving...' : 'Save Adjustment'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}
