import { useCallback, useEffect, useState } from 'react';
import MainLayout from './layouts/MainLayout';
import BillingPage from './pages/BillingPage';
import BusinessProfilePage from './pages/BusinessProfilePage';
import CustomersPage from './pages/CustomersPage';
import DashboardPage from './pages/DashboardPage';
import InventoryPage from './pages/InventoryPage';
import InvoicesPage from './pages/InvoicesPage';
import ProductsPage from './pages/ProductsPage';
import ReportsPage from './pages/ReportsPage';
import SettingsPage from './pages/SettingsPage';
import { businessProfileService } from './services/businessProfileService';
import { reportService } from './services/reportService';
import { RouterProvider, useRouter } from './utils/router';
import './App.css';

function AppRoutes() {
  const { path } = useRouter();
  const [businessProfile, setBusinessProfile] = useState(null);
  const [lowStockCount, setLowStockCount] = useState(0);

  const loadHeaderMeta = useCallback(async () => {
    try {
      const [profileRes, dashRes] = await Promise.all([
        businessProfileService.get(),
        reportService.dashboard(),
      ]);
      setBusinessProfile(profileRes.data || null);
      setLowStockCount(dashRes.data?.low_stock_count || 0);
    } catch {
      // Page-level alerts surface connection errors cleanly.
    }
  }, []);

  useEffect(() => {
    loadHeaderMeta();
  }, [loadHeaderMeta]);

  const renderPage = () => {
    switch (path) {
      case '/business-profile':
        return <BusinessProfilePage onProfileUpdated={(p) => setBusinessProfile(p)} />;
      case '/products':
        return <ProductsPage />;
      case '/customers':
        return <CustomersPage />;
      case '/billing':
      case '/orders/new':
        return <BillingPage businessProfile={businessProfile} onOrderCreated={loadHeaderMeta} />;
      case '/invoices':
      case '/orders':
        return <InvoicesPage businessProfile={businessProfile} />;
      case '/inventory':
        return <InventoryPage onLowStockCountChange={setLowStockCount} />;
      case '/reports':
        return <ReportsPage />;
      case '/settings':
        return <SettingsPage businessProfile={businessProfile} />;
      case '/':
      default:
        return <DashboardPage businessProfile={businessProfile} onLowStockCountChange={setLowStockCount} />;
    }
  };

  return (
    <MainLayout businessProfile={businessProfile} lowStockCount={lowStockCount}>
      {renderPage()}
    </MainLayout>
  );
}

export default function App() {
  return (
    <RouterProvider>
      <AppRoutes />
    </RouterProvider>
  );
}
