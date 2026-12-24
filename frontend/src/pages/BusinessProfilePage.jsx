import { useEffect, useState } from 'react';
import { ErrorAlert, LoadingSpinner, SuccessAlert } from '../components/Common';
import { businessProfileService } from '../services/businessProfileService';
import { getErrorMessage } from '../utils/format';

const EMPTY_FORM = {
  business_name: '',
  owner_name: '',
  mobile: '',
  email: '',
  address: '',
  gst_number: '',
  state: '',
  city: '',
  pincode: '',
  invoice_prefix: 'INV',
  invoice_footer_text: '',
  currency_code: 'INR',
  currency_symbol: '₹',
  default_low_stock_threshold: 10,
};

export default function BusinessProfilePage({ onProfileUpdated }) {
  const [form, setForm] = useState(EMPTY_FORM);
  const [logoUrl, setLogoUrl] = useState(null);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [uploading, setUploading] = useState(false);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');

  useEffect(() => {
    (async () => {
      setLoading(true);
      try {
        const res = await businessProfileService.get();
        if (res.data) {
          setForm({ ...EMPTY_FORM, ...res.data });
          setLogoUrl(res.data.logo_url || null);
        }
      } catch (err) {
        setError(getErrorMessage(err));
      } finally {
        setLoading(false);
      }
    })();
  }, []);

  const handleChange = (e) => {
    const { name, value } = e.target;
    setForm((prev) => ({ ...prev, [name]: value }));
  };

  const handleSave = async (e) => {
    e.preventDefault();
    setSaving(true);
    setError('');
    setSuccess('');
    try {
      const res = await businessProfileService.save({
        ...form,
        default_low_stock_threshold: Number(form.default_low_stock_threshold || 0),
      });
      setForm({ ...EMPTY_FORM, ...res.data });
      setLogoUrl(res.data.logo_url || null);
      setSuccess('Business profile saved successfully.');
      if (onProfileUpdated) onProfileUpdated(res.data);
    } catch (err) {
      setError(getErrorMessage(err));
    } finally {
      setSaving(false);
    }
  };

  const handleLogoChange = async (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    setUploading(true);
    setError('');
    setSuccess('');
    try {
      const res = await businessProfileService.uploadLogo(file);
      setLogoUrl(res.data.logo_url || null);
      setSuccess('Business logo updated successfully.');
      if (onProfileUpdated) onProfileUpdated(res.data);
    } catch (err) {
      setError(getErrorMessage(err));
    } finally {
      setUploading(false);
      e.target.value = '';
    }
  };

  const handleRemoveLogo = async () => {
    setUploading(true);
    setError('');
    setSuccess('');
    try {
      const res = await businessProfileService.deleteLogo();
      setLogoUrl(null);
      setSuccess('Business logo removed.');
      if (onProfileUpdated) onProfileUpdated(res.data);
    } catch (err) {
      setError(getErrorMessage(err));
    } finally {
      setUploading(false);
    }
  };

  if (loading) return <LoadingSpinner label="Loading business profile..." />;

  return (
    <div>
      <div className="mb-4">
        <h2 className="h4 fw-bold mb-1">Business Profile</h2>
        <p className="text-secondary small mb-0">These details automatically appear on every generated invoice and email.</p>
      </div>

      <ErrorAlert message={error} onClose={() => setError('')} />
      <SuccessAlert message={success} onClose={() => setSuccess('')} />

      <div className="row g-3">
        <div className="col-lg-4">
          <div className="card border-0 shadow-sm">
            <div className="card-body text-center">
              <h6 className="fw-bold mb-3">Business Logo</h6>
              <div className="logo-preview-box mx-auto mb-3">
                {logoUrl ? (
                  <img src={logoUrl} alt="Business Logo" className="img-fluid" style={{ maxHeight: 140 }} />
                ) : (
                  <span className="text-secondary small">No logo uploaded</span>
                )}
              </div>
              <label className="btn btn-outline-primary btn-sm w-100 mb-2">
                {uploading ? 'Uploading...' : 'Upload / Change Logo'}
                <input type="file" accept="image/png,image/jpeg,image/webp" hidden onChange={handleLogoChange} disabled={uploading} />
              </label>
              {logoUrl && (
                <button type="button" className="btn btn-outline-danger btn-sm w-100" onClick={handleRemoveLogo} disabled={uploading}>
                  Remove Logo
                </button>
              )}
              <div className="small text-secondary mt-2">PNG, JPG or WEBP (max 2 MB).</div>
            </div>
          </div>
        </div>

        <div className="col-lg-8">
          <form onSubmit={handleSave} className="card border-0 shadow-sm">
            <div className="card-body">
              <h6 className="fw-bold mb-3">Shop & Invoice Details</h6>
              <div className="row g-3">
                <div className="col-md-6">
                  <label className="form-label small fw-semibold">Business / Shop Name *</label>
                  <input name="business_name" className="form-control" value={form.business_name} onChange={handleChange} required />
                </div>
                <div className="col-md-6">
                  <label className="form-label small fw-semibold">Owner Name</label>
                  <input name="owner_name" className="form-control" value={form.owner_name || ''} onChange={handleChange} />
                </div>
                <div className="col-md-6">
                  <label className="form-label small fw-semibold">Mobile Number</label>
                  <input name="mobile" className="form-control" value={form.mobile || ''} onChange={handleChange} />
                </div>
                <div className="col-md-6">
                  <label className="form-label small fw-semibold">Email Address</label>
                  <input type="email" name="email" className="form-control" value={form.email || ''} onChange={handleChange} />
                </div>
                <div className="col-12">
                  <label className="form-label small fw-semibold">Business Address</label>
                  <textarea name="address" rows="2" className="form-control" value={form.address || ''} onChange={handleChange} />
                </div>
                <div className="col-md-4">
                  <label className="form-label small fw-semibold">City</label>
                  <input name="city" className="form-control" value={form.city || ''} onChange={handleChange} />
                </div>
                <div className="col-md-4">
                  <label className="form-label small fw-semibold">State</label>
                  <input name="state" className="form-control" value={form.state || ''} onChange={handleChange} />
                </div>
                <div className="col-md-4">
                  <label className="form-label small fw-semibold">Pincode</label>
                  <input name="pincode" className="form-control" value={form.pincode || ''} onChange={handleChange} />
                </div>
                <div className="col-md-4">
                  <label className="form-label small fw-semibold">GST Number (GSTIN)</label>
                  <input name="gst_number" className="form-control" value={form.gst_number || ''} onChange={handleChange} placeholder="33ABCDE1234F1Z5" />
                </div>
                <div className="col-md-4">
                  <label className="form-label small fw-semibold">Invoice Prefix</label>
                  <input name="invoice_prefix" className="form-control" value={form.invoice_prefix || 'INV'} onChange={handleChange} />
                </div>
                <div className="col-md-4">
                  <label className="form-label small fw-semibold">Default Low-Stock Threshold</label>
                  <input type="number" min="0" name="default_low_stock_threshold" className="form-control" value={form.default_low_stock_threshold ?? 10} onChange={handleChange} />
                </div>
                <div className="col-12">
                  <label className="form-label small fw-semibold">Invoice Footer Text</label>
                  <textarea name="invoice_footer_text" rows="2" className="form-control" value={form.invoice_footer_text || ''} onChange={handleChange} />
                </div>
              </div>

              <div className="mt-4 d-flex justify-content-end">
                <button type="submit" className="btn btn-primary px-4" disabled={saving}>
                  {saving ? 'Saving...' : 'Save Business Profile'}
                </button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  );
}
