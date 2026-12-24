import { useState } from 'react';
import Icon from '../components/Icon';
import { useRouter } from '../utils/router';

const NAV_ITEMS = [
  { path: '/', label: 'Dashboard', icon: 'dashboard' },
  { path: '/business-profile', label: 'Business Profile', icon: 'building' },
  { path: '/products', label: 'Products / Items', icon: 'box' },
  { path: '/customers', label: 'Customers', icon: 'users' },
  { path: '/billing', label: 'Billing / New Invoice', icon: 'pos' },
  { path: '/invoices', label: 'Invoice History', icon: 'receipt' },
  { path: '/inventory', label: 'Inventory', icon: 'layers' },
  { path: '/reports', label: 'Reports', icon: 'chart' },
  { path: '/settings', label: 'Settings', icon: 'settings' },
];

export default function MainLayout({ children, businessProfile, lowStockCount = 0 }) {
  const { path, navigate } = useRouter();
  const [sidebarOpen, setSidebarOpen] = useState(false);

  const handleNav = (to) => {
    navigate(to);
    setSidebarOpen(false);
  };

  return (
    <div className="app-shell">
      {sidebarOpen && <div className="sidebar-backdrop d-lg-none" onClick={() => setSidebarOpen(false)} />}

      <aside className={`app-sidebar ${sidebarOpen ? 'open' : ''}`}>
        <div className="sidebar-brand">
          {businessProfile?.logo_url ? (
            <img src={businessProfile.logo_url} alt="Logo" className="sidebar-logo-img" />
          ) : (
            <span className="sidebar-logo-fallback">M</span>
          )}
          <div className="overflow-hidden">
            <div className="fw-bold text-white text-truncate">{businessProfile?.business_name || 'MallowStore'}</div>
            <div className="text-white-50" style={{ fontSize: 11 }}>Billing & Inventory</div>
          </div>
        </div>

        <nav className="sidebar-nav">
          {NAV_ITEMS.map((item) => {
            const active = path === item.path;
            return (
              <button
                key={item.path}
                type="button"
                className={`sidebar-link ${active ? 'active' : ''}`}
                onClick={() => handleNav(item.path)}
              >
                <Icon name={item.icon} size={17} />
                <span className="flex-grow-1 text-start">{item.label}</span>
                {item.path === '/inventory' && lowStockCount > 0 && (
                  <span className="badge rounded-pill bg-danger">{lowStockCount}</span>
                )}
              </button>
            );
          })}
        </nav>
      </aside>

      <div className="app-main">
        <header className="app-topbar no-print">
          <div className="d-flex align-items-center gap-2">
            <button
              type="button"
              className="btn btn-light btn-sm d-lg-none"
              aria-label="Toggle Menu"
              onClick={() => setSidebarOpen((v) => !v)}
            >
              <Icon name="menu" size={18} />
            </button>
            <span className="fw-semibold text-dark d-none d-sm-inline">
              {businessProfile?.business_name || 'MallowStore'} — Billing Software
            </span>
          </div>

          <div className="d-flex align-items-center gap-2">
            <button
              type="button"
              className="btn btn-primary btn-sm d-flex align-items-center gap-1"
              onClick={() => handleNav('/billing')}
            >
              <Icon name="plus" size={15} />
              <span className="d-none d-sm-inline">New Invoice</span>
            </button>
            <button
              type="button"
              className="btn btn-light btn-sm position-relative"
              title="Low stock alerts"
              onClick={() => handleNav('/inventory')}
            >
              <Icon name="bell" size={17} />
              {lowStockCount > 0 && (
                <span className="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style={{ fontSize: 10 }}>
                  {lowStockCount}
                </span>
              )}
            </button>
            <span className="admin-pill d-none d-md-inline">
              {businessProfile?.owner_name || 'Admin'}
            </span>
          </div>
        </header>

        <main className="app-content">{children}</main>
      </div>
    </div>
  );
}
