import { API_BASE_URL } from '../services/api';
import { useRouter } from '../utils/router';

export default function SettingsPage({ businessProfile }) {
  const { navigate } = useRouter();

  return (
    <div>
      <div className="mb-4">
        <h2 className="h4 fw-bold mb-1">Settings</h2>
        <p className="text-secondary small mb-0">Application configuration, invoice defaults, and system status.</p>
      </div>

      <div className="row g-3">
        <div className="col-md-6">
          <div className="card border-0 shadow-sm h-100">
            <div className="card-body">
              <h6 className="fw-bold mb-3">Store Configuration</h6>
              <dl className="row small mb-0">
                <dt className="col-6 text-secondary">Business Name</dt>
                <dd className="col-6">{businessProfile?.business_name || 'MallowStore'}</dd>
                <dt className="col-6 text-secondary">Invoice Prefix</dt>
                <dd className="col-6">{businessProfile?.invoice_prefix || 'INV'}</dd>
                <dt className="col-6 text-secondary">Currency</dt>
                <dd className="col-6">{businessProfile?.currency_code || 'INR'} ({businessProfile?.currency_symbol || '₹'})</dd>
                <dt className="col-6 text-secondary">Rounding Strategy</dt>
                <dd className="col-6">HALF_UP (2 decimals, BCMath)</dd>
                <dt className="col-6 text-secondary">Default Low-Stock Alert</dt>
                <dd className="col-6">{businessProfile?.default_low_stock_threshold ?? 10} units</dd>
              </dl>
              <button type="button" className="btn btn-outline-primary btn-sm mt-3" onClick={() => navigate('/business-profile')}>
                Edit Business Profile
              </button>
            </div>
          </div>
        </div>

        <div className="col-md-6">
          <div className="card border-0 shadow-sm h-100">
            <div className="card-body">
              <h6 className="fw-bold mb-3">System Integration</h6>
              <dl className="row small mb-0">
                <dt className="col-5 text-secondary">API Endpoint</dt>
                <dd className="col-7 text-break"><code>{API_BASE_URL}</code></dd>
                <dt className="col-5 text-secondary">Email Queue</dt>
                <dd className="col-7"><code>php artisan queue:work</code></dd>
                <dt className="col-5 text-secondary">Logo Storage</dt>
                <dd className="col-7"><code>php artisan storage:link</code></dd>
                <dt className="col-5 text-secondary">Invoice Printing</dt>
                <dd className="col-7">Browser Print / Save as PDF (A4 ready)</dd>
              </dl>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
