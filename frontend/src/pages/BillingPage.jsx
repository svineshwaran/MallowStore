import { useEffect, useMemo, useRef, useState } from 'react';
import { ErrorAlert, LoadingSpinner, SuccessAlert } from '../components/Common';
import Icon from '../components/Icon';
import InvoiceModal from '../components/InvoiceModal';
import { customerService } from '../services/customerService';
import { inventoryService } from '../services/inventoryService';
import { orderService } from '../services/orderService';
import { productService } from '../services/productService';
import { formatINR, getErrorMessage, todayISO } from '../utils/format';

const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
const INR_DENOMINATIONS = [500, 200, 100, 50, 20, 10, 5, 2, 1];

function calculateChangeBreakdown(amount) {
  const paiseTotal = Math.round(amount * 100);
  if (paiseTotal <= 0) return [];
  let rupees = Math.floor(paiseTotal / 100);
  const paise = paiseTotal % 100;
  const parts = [];

  INR_DENOMINATIONS.forEach((denom) => {
    const count = Math.floor(rupees / denom);
    if (count > 0) {
      parts.push(`${count}×₹${denom}`);
      rupees -= count * denom;
    }
  });

  if (paise > 0) {
    parts.push(`${paise}p`);
  }

  return parts;
}

export default function BillingPage({ businessProfile, onOrderCreated }) {
  const [products, setProducts] = useState([]);
  const [lowStockItems, setLowStockItems] = useState([]);
  const [loading, setLoading] = useState(true);

  // Unified Customer fields (ALWAYS visible: Email auto-search + Name + Phone)
  const [customerEmail, setCustomerEmail] = useState('');
  const [customerName, setCustomerName] = useState('');
  const [customerPhone, setCustomerPhone] = useState('');
  const [emailTouched, setEmailTouched] = useState(false);

  const [customerSuggestions, setCustomerSuggestions] = useState([]);
  const [customerMenuOpen, setCustomerMenuOpen] = useState(false);
  const [customerSearching, setCustomerSearching] = useState(false);
  const [customerHighlight, setCustomerHighlight] = useState(0);
  const [selectedCustomer, setSelectedCustomer] = useState(null);
  const customerBoxRef = useRef(null);

  // Product name/SKU auto-search state
  const [productQuery, setProductQuery] = useState('');
  const [productSuggestions, setProductSuggestions] = useState([]);
  const [productMenuOpen, setProductMenuOpen] = useState(false);
  const [productSearching, setProductSearching] = useState(false);
  const [productHighlight, setProductHighlight] = useState(0);
  const productBoxRef = useRef(null);
  const productInputRef = useRef(null);

  const [invoiceDate, setInvoiceDate] = useState(todayISO());
  const [cart, setCart] = useState([]);
  const [stockWarnings, setStockWarnings] = useState({});
  const [discountType, setDiscountType] = useState('');
  const [discountValue, setDiscountValue] = useState('');
  const [paymentMethod, setPaymentMethod] = useState('cash');
  const [paymentStatus, setPaymentStatus] = useState('paid');
  const [amountPaid, setAmountPaid] = useState('');
  const [amountGiven, setAmountGiven] = useState('');
  const [paymentRef, setPaymentRef] = useState('');
  const [notes, setNotes] = useState('');

  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');
  const [createdOrder, setCreatedOrder] = useState(null);

  const loadProductsSnapshot = async () => {
    setLoading(true);
    try {
      const [prodRes, lowRes] = await Promise.all([
        productService.list({ per_page: 24, active_only: 1 }),
        inventoryService.lowStock(),
      ]);
      setProducts(prodRes.data.data || []);
      setLowStockItems(lowRes.data || []);
    } catch (err) {
      setError(getErrorMessage(err));
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    loadProductsSnapshot();
  }, []);

  // Close autocomplete dropdowns when clicking outside.
  useEffect(() => {
    const onDocClick = (e) => {
      if (customerBoxRef.current && !customerBoxRef.current.contains(e.target)) {
        setCustomerMenuOpen(false);
      }
      if (productBoxRef.current && !productBoxRef.current.contains(e.target)) {
        setProductMenuOpen(false);
      }
    };
    document.addEventListener('mousedown', onDocClick);
    return () => document.removeEventListener('mousedown', onDocClick);
  }, []);

  // Live debounced auto-search for customers by email, name, or mobile.
  useEffect(() => {
    if (!customerMenuOpen) return;
    const timer = setTimeout(async () => {
      setCustomerSearching(true);
      try {
        const res = await customerService.list({
          search: customerEmail.trim() || undefined,
          per_page: 10,
        });
        const list = res.data.data || [];
        setCustomerSuggestions(list);
        setCustomerHighlight(0);

        // If user typed an exact email match, auto-fill Name & Phone right away.
        const typed = customerEmail.trim().toLowerCase();
        if (typed && !selectedCustomer) {
          const exact = list.find((c) => c.email.toLowerCase() === typed);
          if (exact) {
            setSelectedCustomer(exact);
            setCustomerName(exact.name || '');
            setCustomerPhone(exact.mobile || '');
          }
        }
      } catch {
        setCustomerSuggestions([]);
      } finally {
        setCustomerSearching(false);
      }
    }, 180);
    return () => clearTimeout(timer);
  }, [customerEmail, customerMenuOpen, selectedCustomer]);

  // Live debounced auto-search for products (by name or SKU across ALL 100+ items).
  useEffect(() => {
    if (!productMenuOpen) return;
    const timer = setTimeout(async () => {
      setProductSearching(true);
      try {
        const res = await productService.list({
          search: productQuery.trim() || undefined,
          per_page: 12,
          active_only: 1,
        });
        setProductSuggestions(res.data.data || []);
        setProductHighlight(0);
      } catch {
        setProductSuggestions([]);
      } finally {
        setProductSearching(false);
      }
    }, 160);
    return () => clearTimeout(timer);
  }, [productQuery, productMenuOpen]);

  const trimmedEmail = customerEmail.trim();
  const isEmailValid = trimmedEmail.length > 0 && EMAIL_REGEX.test(trimmedEmail);
  const showEmailError = emailTouched && trimmedEmail.length > 0 && !isEmailValid;

  const selectCustomer = (customer) => {
    setSelectedCustomer(customer);
    setCustomerEmail(customer.email || '');
    setCustomerName(customer.name || '');
    setCustomerPhone(customer.mobile || '');
    setEmailTouched(false);
    setCustomerMenuOpen(false);
    setError('');
  };

  const clearCustomer = () => {
    setSelectedCustomer(null);
    setCustomerEmail('');
    setCustomerName('');
    setCustomerPhone('');
    setEmailTouched(false);
    setError('');
  };

  const handleEmailChange = (val) => {
    setCustomerEmail(val);
    setEmailTouched(true);
    setCustomerMenuOpen(true);

    // If user modifies the email away from the selected customer, switch back to "new customer" mode.
    if (selectedCustomer && val.trim().toLowerCase() !== selectedCustomer.email.toLowerCase()) {
      setSelectedCustomer(null);
      setCustomerName('');
      setCustomerPhone('');
    }
  };

  const handleCustomerKeyDown = (e) => {
    if (!customerMenuOpen && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
      setCustomerMenuOpen(true);
      return;
    }
    if (!customerMenuOpen || customerSuggestions.length === 0) return;

    if (e.key === 'ArrowDown') {
      e.preventDefault();
      setCustomerHighlight((prev) => (prev + 1) % customerSuggestions.length);
    } else if (e.key === 'ArrowUp') {
      e.preventDefault();
      setCustomerHighlight((prev) => (prev - 1 + customerSuggestions.length) % customerSuggestions.length);
    } else if (e.key === 'Enter') {
      e.preventDefault();
      const chosen = customerSuggestions[customerHighlight];
      if (chosen) selectCustomer(chosen);
    } else if (e.key === 'Escape') {
      setCustomerMenuOpen(false);
    }
  };

  const addToCart = (product, fromAutocomplete = false) => {
    setError('');
    if (product.stock_on_hand <= 0) {
      setError(`${product.name} is out of stock.`);
      return;
    }

    setCart((prev) => {
      const existing = prev.find((i) => i.product_id === product.id);
      if (existing) {
        if (existing.quantity + 1 > product.stock_on_hand) {
          const msg = `Stock over! Only ${product.stock_on_hand} ${product.unit_of_measure || 'pcs'} left for ${product.name}.`;
          setError(msg);
          setStockWarnings((w) => ({ ...w, [product.id]: `Max stock reached (${product.stock_on_hand} ${product.unit_of_measure || 'pcs'} left)` }));
          return prev;
        }
        setStockWarnings((w) => {
          if (!w[product.id]) return w;
          const next = { ...w };
          delete next[product.id];
          return next;
        });
        return prev.map((i) =>
          i.product_id === product.id ? { ...i, quantity: i.quantity + 1 } : i
        );
      }
      return [
        ...prev,
        {
          product_id: product.id,
          name: product.name,
          code: product.code,
          unit_price: Number(product.unit_price),
          tax_percentage: Number(product.tax_percentage || 0),
          stock_on_hand: Number(product.stock_on_hand),
          unit_of_measure: product.unit_of_measure || 'pcs',
          quantity: 1,
        },
      ];
    });

    if (fromAutocomplete) {
      setProductQuery('');
      setProductMenuOpen(false);
      if (productInputRef.current) productInputRef.current.focus();
    }
  };

  const handleProductKeyDown = (e) => {
    if (!productMenuOpen && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
      setProductMenuOpen(true);
      return;
    }
    if (!productMenuOpen || productSuggestions.length === 0) return;

    if (e.key === 'ArrowDown') {
      e.preventDefault();
      setProductHighlight((prev) => (prev + 1) % productSuggestions.length);
    } else if (e.key === 'ArrowUp') {
      e.preventDefault();
      setProductHighlight((prev) => (prev - 1 + productSuggestions.length) % productSuggestions.length);
    } else if (e.key === 'Enter') {
      e.preventDefault();
      const chosen = productSuggestions[productHighlight];
      if (chosen) addToCart(chosen, true);
    } else if (e.key === 'Escape') {
      setProductMenuOpen(false);
    }
  };

  const clearRowWarning = (productId) => {
    setStockWarnings((prev) => {
      if (!prev[productId]) return prev;
      const next = { ...prev };
      delete next[productId];
      return next;
    });
  };

  const updateQty = (productId, rawQty) => {
    const qty = parseInt(rawQty, 10);
    if (Number.isNaN(qty) || qty < 1) return;
    setCart((prev) =>
      prev.map((item) => {
        if (item.product_id !== productId) return item;
        if (qty > item.stock_on_hand) {
          const unit = item.unit_of_measure || 'pcs';
          const msg = `Stock over! Only ${item.stock_on_hand} ${unit} left for ${item.name}.`;
          setError(msg);
          setStockWarnings((w) => ({
            ...w,
            [productId]: `Stock limit! Only ${item.stock_on_hand} ${unit} available`,
          }));
          return { ...item, quantity: item.stock_on_hand };
        }
        clearRowWarning(productId);
        return { ...item, quantity: qty };
      })
    );
  };

  const removeFromCart = (productId) => {
    clearRowWarning(productId);
    setCart((prev) => prev.filter((item) => item.product_id !== productId));
  };

  // Frontend estimate ONLY — backend always recalculates independently.
  const estimate = useMemo(() => {
    const round2 = (n) => Math.round((n + Number.EPSILON) * 100) / 100;
    const subtotal = round2(cart.reduce((sum, i) => sum + i.unit_price * i.quantity, 0));

    let discount = 0;
    const dv = Number(discountValue || 0);
    if (discountType === 'percentage' && dv > 0) {
      discount = round2(Math.min(subtotal, (subtotal * Math.min(dv, 100)) / 100));
    } else if (discountType === 'fixed' && dv > 0) {
      discount = round2(Math.min(subtotal, dv));
    }

    let remaining = discount;
    let taxTotal = 0;
    cart.forEach((item, idx) => {
      const lineSub = round2(item.unit_price * item.quantity);
      let lineDisc = 0;
      if (discount > 0 && subtotal > 0) {
        lineDisc = idx === cart.length - 1 ? remaining : round2((discount * lineSub) / subtotal);
        remaining = round2(remaining - lineDisc);
      }
      const taxable = Math.max(0, round2(lineSub - lineDisc));
      taxTotal = round2(taxTotal + round2((taxable * item.tax_percentage) / 100));
    });

    const grandTotal = round2(subtotal - discount + taxTotal);
    return { subtotal, discount, taxTotal, grandTotal };
  }, [cart, discountType, discountValue]);

  const handleGenerateBill = async () => {
    if (submitting) return;
    setEmailTouched(true);

    if (!trimmedEmail || !isEmailValid) {
      setError('Please enter a valid customer email address (e.g., name@gmail.com).');
      return;
    }

    if (!customerName.trim()) {
      setError('Please enter the customer name.');
      return;
    }

    if (cart.length === 0) {
      setError('Please add at least one product to the cart.');
      return;
    }

    setSubmitting(true);
    setError('');
    setSuccess('');

    try {
      // Use selected existing customer, OR auto-create the new customer inline seamlessly!
      let activeCustomer = selectedCustomer;

      if (!activeCustomer) {
        const lookup = await customerService.list({ search: trimmedEmail, per_page: 10 });
        const exact = (lookup.data.data || []).find(
          (c) => c.email.toLowerCase() === trimmedEmail.toLowerCase()
        );

        if (exact) {
          activeCustomer = exact;
          setSelectedCustomer(exact);
          setCustomerName(exact.name || customerName);
          setCustomerPhone(exact.mobile || customerPhone);
        } else {
          const createdCust = await customerService.create({
            name: customerName.trim(),
            email: trimmedEmail,
            mobile: customerPhone.trim() || null,
          });
          activeCustomer = createdCust.data;
          setSelectedCustomer(activeCustomer);
        }
      }

      const payload = {
        customer_id: Number(activeCustomer.id),
        invoice_date: invoiceDate,
        items: cart.map((i) => ({ product_id: i.product_id, quantity: i.quantity })),
        discount_type: discountType || null,
        discount_value: discountType ? Number(discountValue || 0) : 0,
        payment_method: paymentMethod,
        payment_status: paymentStatus,
        amount_paid: paymentStatus === 'partial' ? Number(amountPaid || 0) : undefined,
        payment_reference: paymentRef || null,
        notes: notes || null,
      };

      const res = await orderService.create(payload);
      setCreatedOrder(res.data);
      setSuccess(`Invoice ${res.data.order_number} generated successfully!`);
      setCart([]);
      setStockWarnings({});
      setDiscountType('');
      setDiscountValue('');
      setAmountPaid('');
      setAmountGiven('');
      setPaymentRef('');
      setNotes('');
      await loadProductsSnapshot();
      if (onOrderCreated) onOrderCreated();
    } catch (err) {
      setError(getErrorMessage(err));
    } finally {
      setSubmitting(false);
    }
  };

  if (loading) return <LoadingSpinner label="Loading billing counter..." />;

  const displayedTiles = productQuery.trim() ? productSuggestions : products;
  const givenNum = Number(amountGiven || 0);
  const hasAmountGiven = amountGiven !== '' && !Number.isNaN(givenNum);
  const changeDiff = hasAmountGiven ? Math.round((givenNum - estimate.grandTotal) * 100) / 100 : 0;
  const changeBreakdown = changeDiff > 0 ? calculateChangeBreakdown(changeDiff) : [];

  return (
    <div>
      <div className="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
          <h2 className="h4 fw-bold mb-1">Billing / New Invoice (POS)</h2>
          <p className="text-secondary small mb-0">Enter customer email (existing auto-fills, new auto-creates) and auto-search products to bill.</p>
        </div>
      </div>

      <ErrorAlert message={error} onClose={() => setError('')} />
      <SuccessAlert message={success} onClose={() => setSuccess('')} />

      <div className="row g-3">
        <div className="col-xl-7">
          <div className="card border-0 shadow-sm">
            <div className="card-body">
              <h6 className="fw-bold mb-2">Product Auto-Search</h6>

              <div className="position-relative mb-3" ref={productBoxRef}>
                <div className="input-group">
                  <span className="input-group-text bg-white border-end-0 text-secondary">
                    <Icon name="search" size={16} />
                  </span>
                  <input
                    ref={productInputRef}
                    type="text"
                    className="form-control border-start-0 ps-0"
                    value={productQuery}
                    onFocus={() => setProductMenuOpen(true)}
                    onChange={(e) => {
                      setProductQuery(e.target.value);
                      setProductMenuOpen(true);
                    }}
                    onKeyDown={handleProductKeyDown}
                    placeholder="Type product name or SKU (e.g., Mouse, ELC-1001) & press Enter..."
                    autoComplete="off"
                  />
                  {productQuery && (
                    <button
                      type="button"
                      className="btn btn-outline-secondary"
                      onClick={() => {
                        setProductQuery('');
                        setProductMenuOpen(false);
                      }}
                    >
                      ✕
                    </button>
                  )}
                </div>

                {productMenuOpen && (
                  <div className="autocomplete-dropdown shadow-lg">
                    {productSearching ? (
                      <div className="autocomplete-empty">Searching products...</div>
                    ) : productSuggestions.length === 0 ? (
                      <div className="autocomplete-empty">No matching products found.</div>
                    ) : (
                      productSuggestions.map((p, idx) => {
                        const out = p.stock_on_hand <= 0;
                        return (
                          <button
                            key={p.id}
                            type="button"
                            disabled={out}
                            className={`autocomplete-item ${idx === productHighlight ? 'active' : ''} ${out ? 'disabled' : ''}`}
                            onMouseEnter={() => setProductHighlight(idx)}
                            onMouseDown={(e) => {
                              e.preventDefault();
                              addToCart(p, true);
                            }}
                          >
                            <div className="d-flex align-items-center gap-2 overflow-hidden">
                              {p.image_url ? (
                                <img src={p.image_url} alt={p.name} className="product-thumb-sm flex-shrink-0" />
                              ) : (
                                <div className="product-thumb-sm product-thumb-fallback flex-shrink-0">{p.name?.slice(0, 2).toUpperCase()}</div>
                              )}
                              <div className="overflow-hidden">
                                <div className="fw-semibold text-truncate">{p.name}</div>
                                <div className="small text-secondary">
                                  {p.code}{p.category?.name ? ` · ${p.category.name}` : ''} · GST {Number(p.tax_percentage || 0).toFixed(0)}%
                                </div>
                              </div>
                            </div>
                            <div className="text-end text-nowrap">
                              <div className="fw-bold text-primary">{formatINR(p.unit_price)}</div>
                              <span className={`badge ${out ? 'bg-danger' : p.stock_on_hand < (p.low_stock_threshold ?? 10) ? 'bg-warning text-dark' : 'bg-success-subtle text-success'}`}>
                                {out ? 'Out' : `${p.stock_on_hand} ${p.unit_of_measure || 'pcs'}`}
                              </span>
                            </div>
                          </button>
                        );
                      })
                    )}
                  </div>
                )}
              </div>

              <div className="small text-secondary fw-semibold mb-2">
                {productQuery.trim() ? 'Matching Products' : 'Quick Pick Products (search above for all 100+ items)'}
              </div>

              <div className="row g-2 pos-product-grid">
                {displayedTiles.map((p) => {
                  const out = p.stock_on_hand <= 0;
                  return (
                    <div className="col-md-4 col-sm-6" key={p.id}>
                      <button
                        type="button"
                        disabled={out}
                        onClick={() => addToCart(p)}
                        className={`pos-product-tile w-100 text-start ${out ? 'disabled' : ''}`}
                      >
                        {p.image_url ? (
                          <img src={p.image_url} alt={p.name} className="pos-tile-img mb-2" />
                        ) : (
                          <div className="pos-tile-img product-thumb-fallback mb-2">{p.name?.slice(0, 2).toUpperCase()}</div>
                        )}
                        <div className="fw-semibold text-truncate text-dark">{p.name}</div>
                        <div className="small text-secondary">{p.code}</div>
                        <div className="d-flex justify-content-between align-items-center mt-2">
                          <span className="fw-bold text-primary">{formatINR(p.unit_price)}</span>
                          <span className={`badge ${out ? 'bg-danger' : p.stock_on_hand < (p.low_stock_threshold ?? 10) ? 'bg-warning text-dark' : 'bg-success-subtle text-success'}`}>
                            {out ? 'Out' : `${p.stock_on_hand} left`}
                          </span>
                        </div>
                        <div className="text-secondary" style={{ fontSize: 11 }}>GST {Number(p.tax_percentage || 0).toFixed(0)}%</div>
                      </button>
                    </div>
                  );
                })}
                {displayedTiles.length === 0 && (
                  <div className="col-12 text-center text-secondary py-4 small">No matching products found.</div>
                )}
              </div>
            </div>
          </div>

          {/* Low Stock Alert Panel (matches assignment wireframe) */}
          <div className="card border-0 shadow-sm mt-3 border-start border-4 border-warning">
            <div className="card-body py-3">
              <div className="d-flex justify-content-between align-items-center mb-2">
                <h6 className="fw-bold mb-0 d-flex align-items-center gap-2 text-warning-emphasis">
                  <Icon name="alert" size={16} /> Low Stock Alert
                </h6>
                <span className={`badge ${lowStockItems.length > 0 ? 'bg-warning text-dark' : 'bg-success-subtle text-success'}`}>
                  {lowStockItems.length} items
                </span>
              </div>
              {lowStockItems.length === 0 ? (
                <div className="small text-success">All active products are sufficiently stocked.</div>
              ) : (
                <div className="d-flex flex-wrap gap-2">
                  {lowStockItems.slice(0, 10).map((item) => (
                    <button
                      key={item.id}
                      type="button"
                      disabled={item.stock_on_hand <= 0}
                      onClick={() => addToCart(item)}
                      className="btn btn-sm btn-outline-warning text-dark bg-warning-subtle d-flex align-items-center gap-2"
                      title={item.stock_on_hand > 0 ? 'Click to add to bill' : 'Out of stock'}
                    >
                      <span className="fw-semibold">{item.name}</span>
                      <span className={`badge ${item.stock_on_hand <= 0 ? 'bg-danger' : 'bg-warning text-dark'}`}>
                        {item.stock_on_hand} left
                      </span>
                    </button>
                  ))}
                  {lowStockItems.length > 10 && (
                    <span className="small text-secondary align-self-center">+{lowStockItems.length - 10} more</span>
                  )}
                </div>
              )}
            </div>
          </div>
        </div>

        <div className="col-xl-5">
          {/* Unified Customer Card: ALWAYS visible Email (auto-search + new), Name, Phone */}
          <div className="card border-0 shadow-sm mb-3">
            <div className="card-body">
              <div className="d-flex justify-content-between align-items-center mb-2">
                <div className="d-flex align-items-center gap-2">
                  <h6 className="fw-bold mb-0">Customer Details</h6>
                  {selectedCustomer ? (
                    <span className="badge bg-success-subtle text-success">Existing</span>
                  ) : isEmailValid ? (
                    <span className="badge bg-info-subtle text-info-emphasis">New Customer</span>
                  ) : null}
                </div>
                <input
                  type="date"
                  className="form-control form-control-sm w-auto"
                  value={invoiceDate}
                  onChange={(e) => setInvoiceDate(e.target.value)}
                />
              </div>

              <div className="row g-2">
                <div className="col-12 position-relative" ref={customerBoxRef}>
                  <label className="form-label small fw-semibold mb-1">Email (Gmail) *</label>
                  <div className="input-group input-group-sm">
                    <span className="input-group-text bg-white border-end-0 text-secondary">
                      <Icon name="search" size={14} />
                    </span>
                    <input
                      type="email"
                      className={`form-control border-start-0 ps-0 ${showEmailError ? 'is-invalid' : isEmailValid ? 'is-valid' : ''}`}
                      value={customerEmail}
                      onFocus={() => setCustomerMenuOpen(true)}
                      onBlur={() => setEmailTouched(true)}
                      onChange={(e) => handleEmailChange(e.target.value)}
                      onKeyDown={handleCustomerKeyDown}
                      placeholder="Search existing or enter new email (e.g., name@gmail.com)"
                      autoComplete="off"
                    />
                    {(customerEmail || selectedCustomer) && (
                      <button type="button" className="btn btn-outline-secondary" onClick={clearCustomer} title="Clear customer">
                        ✕
                      </button>
                    )}
                  </div>
                  {showEmailError && (
                    <div className="text-danger mt-1" style={{ fontSize: 12 }}>
                      Please enter a valid email address (e.g., name@gmail.com).
                    </div>
                  )}

                  {customerMenuOpen && (
                    <div className="autocomplete-dropdown shadow-lg">
                      {customerSearching ? (
                        <div className="autocomplete-empty">Searching customers...</div>
                      ) : customerSuggestions.length === 0 ? (
                        <div className="autocomplete-empty">
                          {isEmailValid ? (
                            <span className="text-primary">New email <strong>{trimmedEmail}</strong> — fill Name &amp; Phone below.</span>
                          ) : (
                            'No matching customer found. Enter a valid email to add as new.'
                          )}
                        </div>
                      ) : (
                        customerSuggestions.map((c, idx) => (
                          <button
                            key={c.id}
                            type="button"
                            className={`autocomplete-item ${idx === customerHighlight ? 'active' : ''}`}
                            onMouseEnter={() => setCustomerHighlight(idx)}
                            onMouseDown={(e) => {
                              e.preventDefault();
                              selectCustomer(c);
                            }}
                          >
                            <div className="overflow-hidden">
                              <div className="fw-semibold text-truncate">{c.email}</div>
                              <div className="small text-secondary text-truncate">
                                {c.name}{c.mobile ? ` · ${c.mobile}` : ''}
                              </div>
                            </div>
                            <span className="badge bg-success-subtle text-success">Auto-fill</span>
                          </button>
                        ))
                      )}
                    </div>
                  )}
                </div>

                <div className="col-md-6">
                  <label className="form-label small fw-semibold mb-1">Name *</label>
                  <input
                    type="text"
                    className="form-control form-control-sm"
                    value={customerName}
                    readOnly={Boolean(selectedCustomer)}
                    onChange={(e) => setCustomerName(e.target.value)}
                    placeholder="Customer name"
                  />
                </div>

                <div className="col-md-6">
                  <label className="form-label small fw-semibold mb-1">Phone</label>
                  <input
                    type="tel"
                    className="form-control form-control-sm"
                    value={customerPhone}
                    readOnly={Boolean(selectedCustomer)}
                    onChange={(e) => setCustomerPhone(e.target.value)}
                    placeholder="Mobile number"
                  />
                </div>
              </div>

              {selectedCustomer && (
                <div className="small text-success mt-2 d-flex justify-content-between align-items-center">
                  <span>Auto-filled from existing customer record.</span>
                  <button type="button" className="btn btn-link btn-sm p-0 text-decoration-none" onClick={clearCustomer}>
                    Change Customer
                  </button>
                </div>
              )}
              {!selectedCustomer && isEmailValid && (
                <div className="small text-secondary mt-2">
                  New customer will be created automatically when you generate the bill.
                </div>
              )}
            </div>
          </div>

          <div className="card border-0 shadow-sm">
            <div className="card-body">
              <div className="d-flex justify-content-between align-items-center mb-2">
                <h6 className="fw-bold mb-0">Cart ({cart.length} items)</h6>
                {cart.length > 0 && (
                  <button
                    type="button"
                    className="btn btn-link btn-sm text-danger p-0"
                    onClick={() => {
                      setCart([]);
                      setStockWarnings({});
                    }}
                  >
                    Clear Cart
                  </button>
                )}
              </div>

              {cart.length === 0 ? (
                <div className="text-center text-secondary py-4 small bg-light rounded">Search a product above or click a tile to add it to the bill.</div>
              ) : (
                <div className="table-responsive mb-3">
                  <table className="table table-sm align-middle small mb-0">
                    <thead>
                      <tr>
                        <th>Item</th>
                        <th style={{ width: 112 }}>Qty</th>
                        <th className="text-end">Line Total</th>
                        <th />
                      </tr>
                    </thead>
                    <tbody>
                      {cart.map((item) => {
                        const atMax = item.quantity >= item.stock_on_hand;
                        const rowWarning = stockWarnings[item.product_id];
                        return (
                          <tr key={item.product_id}>
                            <td>
                              <div className="fw-semibold">{item.name}</div>
                              <div className="text-secondary">
                                {formatINR(item.unit_price)} · {item.tax_percentage}% GST ·{' '}
                                <span className={atMax ? 'text-danger fw-semibold' : ''}>
                                  {item.stock_on_hand} {item.unit_of_measure || 'pcs'} left
                                </span>
                              </div>
                              {rowWarning && (
                                <div className="text-danger fw-semibold mt-1" style={{ fontSize: 11 }}>
                                  ⚠ {rowWarning}
                                </div>
                              )}
                            </td>
                            <td>
                              <div className="input-group input-group-sm flex-nowrap" style={{ width: 106 }}>
                                <button
                                  type="button"
                                  className="btn btn-outline-secondary px-2"
                                  onClick={() => updateQty(item.product_id, item.quantity - 1)}
                                  disabled={item.quantity <= 1}
                                >
                                  −
                                </button>
                                <input
                                  type="number"
                                  min="1"
                                  className={`form-control text-center px-1 ${rowWarning ? 'border-danger text-danger fw-semibold' : ''}`}
                                  value={item.quantity}
                                  onChange={(e) => updateQty(item.product_id, e.target.value)}
                                />
                                <button
                                  type="button"
                                  className={`btn px-2 ${atMax ? 'btn-outline-danger' : 'btn-outline-secondary'}`}
                                  onClick={() => updateQty(item.product_id, item.quantity + 1)}
                                  title={atMax ? `Only ${item.stock_on_hand} in stock` : 'Increase quantity'}
                                >
                                  +
                                </button>
                              </div>
                            </td>
                            <td className="text-end fw-semibold">
                              {formatINR(item.unit_price * item.quantity)}
                            </td>
                            <td className="text-end">
                              <button type="button" className="btn btn-sm btn-link text-danger p-0" onClick={() => removeFromCart(item.product_id)}>✕</button>
                            </td>
                          </tr>
                        );
                      })}
                    </tbody>
                  </table>
                </div>
              )}

              <div className="row g-2 mb-3">
                <div className="col-6">
                  <label className="form-label small mb-1">Discount Type</label>
                  <select className="form-select form-select-sm" value={discountType} onChange={(e) => setDiscountType(e.target.value)}>
                    <option value="">No Discount</option>
                    <option value="percentage">Percentage (%)</option>
                    <option value="fixed">Fixed (₹)</option>
                  </select>
                </div>
                <div className="col-6">
                  <label className="form-label small mb-1">Discount Value</label>
                  <input
                    type="number"
                    min="0"
                    step="0.01"
                    className="form-control form-control-sm"
                    disabled={!discountType}
                    value={discountValue}
                    onChange={(e) => setDiscountValue(e.target.value)}
                    placeholder="0.00"
                  />
                </div>
                <div className="col-6">
                  <label className="form-label small mb-1">Payment Method</label>
                  <select className="form-select form-select-sm" value={paymentMethod} onChange={(e) => setPaymentMethod(e.target.value)}>
                    <option value="cash">Cash</option>
                    <option value="upi">UPI</option>
                    <option value="card">Card</option>
                    <option value="bank_transfer">Bank Transfer</option>
                  </select>
                </div>
                <div className="col-6">
                  <label className="form-label small mb-1">Payment Status</label>
                  <select className="form-select form-select-sm" value={paymentStatus} onChange={(e) => setPaymentStatus(e.target.value)}>
                    <option value="paid">Paid</option>
                    <option value="partial">Partial</option>
                    <option value="unpaid">Unpaid</option>
                  </select>
                </div>
                {paymentStatus === 'partial' && (
                  <div className="col-6">
                    <label className="form-label small mb-1">Amount Paid (₹)</label>
                    <input type="number" step="0.01" min="0.01" className="form-control form-control-sm" value={amountPaid} onChange={(e) => setAmountPaid(e.target.value)} />
                  </div>
                )}
                {paymentStatus !== 'unpaid' && paymentMethod !== 'cash' && (
                  <div className="col-6">
                    <label className="form-label small mb-1">Payment Ref #</label>
                    <input className="form-control form-control-sm" value={paymentRef} onChange={(e) => setPaymentRef(e.target.value)} placeholder="UPI / Txn ID" />
                  </div>
                )}
                <div className="col-12">
                  <input className="form-control form-control-sm" value={notes} onChange={(e) => setNotes(e.target.value)} placeholder="Optional invoice notes..." />
                </div>
              </div>

              <div className="bg-light rounded p-3 mb-3 small">
                <div className="d-flex justify-content-between mb-1">
                  <span className="text-secondary">Estimated Subtotal</span>
                  <span>{formatINR(estimate.subtotal)}</span>
                </div>
                {estimate.discount > 0 && (
                  <div className="d-flex justify-content-between mb-1 text-danger">
                    <span>Discount</span>
                    <span>-{formatINR(estimate.discount)}</span>
                  </div>
                )}
                <div className="d-flex justify-content-between mb-2">
                  <span className="text-secondary">Estimated Tax (GST)</span>
                  <span>{formatINR(estimate.taxTotal)}</span>
                </div>
                <div className="d-flex justify-content-between border-top pt-2 fs-5 fw-bold text-dark">
                  <span>Grand Total</span>
                  <span>{formatINR(estimate.grandTotal)}</span>
                </div>

                {cart.length > 0 && paymentStatus === 'paid' && (
                  <div className="border-top mt-3 pt-2">
                    <div className="d-flex justify-content-between align-items-center mb-1">
                      <label className="form-label small fw-semibold mb-0">Amount Given by Customer (₹)</label>
                      <div className="d-flex gap-1">
                        <button type="button" className="btn btn-outline-secondary py-0 px-1" style={{ fontSize: 11 }} onClick={() => setAmountGiven(String(estimate.grandTotal.toFixed(2)))}>Exact</button>
                        <button type="button" className="btn btn-outline-secondary py-0 px-1" style={{ fontSize: 11 }} onClick={() => setAmountGiven(String(Math.ceil(estimate.grandTotal / 100) * 100))}>Round 100</button>
                        <button type="button" className="btn btn-outline-secondary py-0 px-1" style={{ fontSize: 11 }} onClick={() => setAmountGiven(String(Math.ceil(estimate.grandTotal / 500) * 500))}>Round 500</button>
                      </div>
                    </div>
                    <input
                      type="number"
                      min="0"
                      step="0.01"
                      className="form-control form-control-sm"
                      value={amountGiven}
                      onChange={(e) => setAmountGiven(e.target.value)}
                      placeholder="e.g., 500 or 2000"
                    />
                    {hasAmountGiven && changeDiff < 0 && (
                      <div className="small text-warning-emphasis fw-semibold mt-2">
                        Short by {formatINR(Math.abs(changeDiff))}
                      </div>
                    )}
                    {hasAmountGiven && changeDiff >= 0 && (
                      <div className="mt-2 p-2 rounded bg-success-subtle text-success-emphasis">
                        <div className="d-flex justify-content-between fw-bold">
                          <span>Balance to Return:</span>
                          <span>{formatINR(changeDiff)}</span>
                        </div>
                        {changeBreakdown.length > 0 && (
                          <div className="mt-1" style={{ fontSize: 11 }}>
                            Change: {changeBreakdown.join(' + ')}
                          </div>
                        )}
                      </div>
                    )}
                  </div>
                )}
              </div>

              <button
                type="button"
                className="btn btn-primary w-100 fw-semibold py-2"
                disabled={submitting || cart.length === 0}
                onClick={handleGenerateBill}
              >
                {submitting ? 'Generating Invoice...' : `Generate Bill (${formatINR(estimate.grandTotal)})`}
              </button>
            </div>
          </div>
        </div>
      </div>

      <InvoiceModal
        order={createdOrder}
        businessProfile={businessProfile}
        onClose={() => setCreatedOrder(null)}
        onPaymentRecorded={(updated) => setCreatedOrder(updated)}
      />
    </div>
  );
}
