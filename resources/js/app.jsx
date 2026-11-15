import React, { useState } from 'react';
import { AuthProvider, useAuth } from './context/AuthContext';
import { ThemeProvider } from './context/ThemeContext';
import LoginPage      from './pages/LoginPage';
import Sidebar        from './components/Sidebar';
import DashboardPage  from './pages/DashboardPage';
import PosPage        from './pages/PosPage';
import ProductsPage   from './pages/ProductsPage';
import { CategoriesPage } from './pages/CategoriesPage';
import BrandsPage     from './pages/BrandsPage';
import CustomersPage  from './pages/CustomersPage';
import SettingsPage   from './pages/SettingsPage';
import PlaceholderPage from './pages/PlaceholderPage';

function AppShell() {
    const { user } = useAuth();
    const [activePage, setActivePage] = useState('dashboard');

    if (!user) return <LoginPage />;

    const renderPage = () => {
        switch (activePage) {
            case 'dashboard':  return <DashboardPage />;
            case 'pos':        return <PosPage />;
            case 'products':   return <ProductsPage />;
            case 'categories': return <CategoriesPage />;
            case 'brands':     return <BrandsPage />;
            case 'customers':  return <CustomersPage />;
            case 'suppliers':  return <PlaceholderPage title="Suppliers" description="Manage your suppliers, track purchase history and payments." />;
            case 'inventory':  return <PlaceholderPage title="Inventory" description="View stock levels, adjust stock, track damaged items and stock history." />;
            case 'purchases':  return <PlaceholderPage title="Purchases" description="Create purchase invoices and manage supplier stock deliveries." />;
            case 'expenses':   return <PlaceholderPage title="Expenses" description="Record shop expenses like rent, electricity, salary, and more." />;
            case 'returns':    return <PlaceholderPage title="Sales & Purchase Returns" description="Process sales returns and purchase returns with stock adjustments." />;
            case 'reports':    return <PlaceholderPage title="Reports" description="Generate daily, weekly, monthly, and yearly reports with PDF/Excel export." />;
            case 'users':      return <PlaceholderPage title="User Management" description="Create and manage admin and staff accounts with role permissions." />;
            case 'settings':   return <SettingsPage />;
            default:           return <DashboardPage />;
        }
    };

    return (
        <div className="flex flex-col h-screen overflow-hidden bg-slate-950 text-slate-100 font-sans">
            <Sidebar activePage={activePage} setActivePage={setActivePage} />

            {/* Main content */}
            <main className="flex-1 overflow-y-auto">
                <div className="p-6 lg:p-8 max-w-screen-2xl mx-auto">
                    {renderPage()}
                </div>
            </main>
        </div>
    );
}

export default function App() {
    return (
        <ThemeProvider>
            <AuthProvider>
                <AppShell />
            </AuthProvider>
        </ThemeProvider>
    );
}
