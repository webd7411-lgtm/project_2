import React, { useState } from 'react';
import { useAuth } from '../context/AuthContext';
import { useTheme } from '../context/ThemeContext';
import {
    Scissors, LayoutDashboard, Package, Tag, Layers, Users, Truck,
    ShoppingCart, Wallet, BarChart2, Settings, LogOut, ChevronLeft,
    ChevronRight, Sun, Moon, Bell, Store, ClipboardList, Boxes,
    RotateCcw, Menu, X, UserCog
} from 'lucide-react';

const navItems = [
    { key: 'dashboard',  label: 'Dashboard',   icon: LayoutDashboard, roles: ['admin','staff'] },
    { key: 'pos',        label: 'POS / Sales',  icon: ShoppingCart,   roles: ['admin','staff'] },
    { key: 'products',   label: 'Products',     icon: Package,        roles: ['admin','staff'] },
    { key: 'categories', label: 'Categories',   icon: Tag,            roles: ['admin'] },
    { key: 'brands',     label: 'Brands',       icon: Layers,         roles: ['admin'] },
    { key: 'inventory',  label: 'Inventory',    icon: Boxes,          roles: ['admin'] },
    { key: 'purchases',  label: 'Purchases',    icon: ClipboardList,  roles: ['admin'] },
    { key: 'customers',  label: 'Customers',    icon: Users,          roles: ['admin','staff'] },
    { key: 'suppliers',  label: 'Suppliers',    icon: Truck,          roles: ['admin'] },
    { key: 'expenses',   label: 'Expenses',     icon: Wallet,         roles: ['admin'] },
    { key: 'returns',    label: 'Returns',      icon: RotateCcw,      roles: ['admin'] },
    { key: 'reports',    label: 'Reports',      icon: BarChart2,      roles: ['admin'] },
    { key: 'users',      label: 'Users',        icon: UserCog,        roles: ['admin'] },
    { key: 'settings',   label: 'Settings',     icon: Settings,       roles: ['admin'] },
];

export default function Sidebar({ activePage, setActivePage }) {
    const { user, logout, isAdmin } = useAuth();
    const { dark, toggleTheme }     = useTheme();
    const [collapsed, setCollapsed] = useState(false);
    const [mobileOpen, setMobileOpen] = useState(false);

    const filteredNav = navItems.filter(item =>
        item.roles.includes(user?.role)
    );

    const SidebarContent = () => (
        <div className={`flex flex-col h-full ${collapsed ? 'w-16' : 'w-60'} transition-all duration-300`}>
            {/* Logo */}
            <div className="flex items-center gap-3 px-4 py-5 border-b border-slate-700/50">
                <div className="flex-shrink-0 w-9 h-9 rounded-xl bg-emerald-gradient flex items-center justify-center shadow-md">
                    <Scissors className="w-5 h-5 text-white" />
                </div>
                {!collapsed && (
                    <div className="min-w-0">
                        <p className="text-sm font-bold text-gold-gradient truncate">Ali Cut Peace</p>
                        <p className="text-xs text-slate-500 truncate">Shop Manager</p>
                    </div>
                )}
                <button
                    onClick={() => setCollapsed(!collapsed)}
                    className="ml-auto hidden lg:flex text-slate-400 hover:text-slate-200 transition p-1 rounded-lg hover:bg-slate-700/50"
                >
                    {collapsed ? <ChevronRight className="w-4 h-4" /> : <ChevronLeft className="w-4 h-4" />}
                </button>
            </div>

            {/* Nav */}
            <nav className="flex-1 overflow-y-auto py-3 space-y-0.5 px-2">
                {filteredNav.map(({ key, label, icon: Icon }) => (
                    <button
                        key={key}
                        onClick={() => { setActivePage(key); setMobileOpen(false); }}
                        className={`w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-150 group
                            ${activePage === key
                                ? 'bg-emerald-600/20 text-emerald-400 border border-emerald-600/30'
                                : 'text-slate-400 hover:bg-slate-700/50 hover:text-slate-200'
                            }`}
                        title={collapsed ? label : undefined}
                    >
                        <Icon className={`w-4 h-4 flex-shrink-0 ${activePage === key ? 'text-emerald-400' : 'text-slate-500 group-hover:text-slate-300'}`} />
                        {!collapsed && <span className="truncate">{label}</span>}
                        {!collapsed && activePage === key && (
                            <span className="ml-auto w-1.5 h-1.5 rounded-full bg-emerald-400" />
                        )}
                    </button>
                ))}
            </nav>

            {/* Bottom */}
            <div className="border-t border-slate-700/50 p-3 space-y-1">
                <button
                    onClick={toggleTheme}
                    className="w-full flex items-center gap-3 px-3 py-2 rounded-xl text-slate-400 hover:bg-slate-700/50 hover:text-slate-200 transition text-sm"
                    title={collapsed ? (dark ? 'Light Mode' : 'Dark Mode') : undefined}
                >
                    {dark ? <Sun className="w-4 h-4 flex-shrink-0" /> : <Moon className="w-4 h-4 flex-shrink-0" />}
                    {!collapsed && <span>{dark ? 'Light Mode' : 'Dark Mode'}</span>}
                </button>

                {!collapsed && (
                    <div className="flex items-center gap-2 px-3 py-2">
                        <div className="w-7 h-7 rounded-full bg-emerald-600 flex items-center justify-center text-xs font-bold text-white flex-shrink-0">
                            {user?.name?.[0]?.toUpperCase()}
                        </div>
                        <div className="min-w-0 flex-1">
                            <p className="text-slate-200 text-xs font-medium truncate">{user?.name}</p>
                            <p className="text-slate-500 text-xs truncate capitalize">{user?.role}</p>
                        </div>
                    </div>
                )}

                <button
                    onClick={logout}
                    className="w-full flex items-center gap-3 px-3 py-2 rounded-xl text-red-400 hover:bg-red-900/20 hover:text-red-300 transition text-sm"
                    title={collapsed ? 'Logout' : undefined}
                >
                    <LogOut className="w-4 h-4 flex-shrink-0" />
                    {!collapsed && <span>Logout</span>}
                </button>
            </div>
        </div>
    );

    return (
        <>
            {/* Mobile hamburger */}
            <button
                onClick={() => setMobileOpen(true)}
                className="lg:hidden fixed top-4 left-4 z-50 p-2 rounded-xl glass-effect text-slate-300"
            >
                <Menu className="w-5 h-5" />
            </button>

            {/* Mobile overlay */}
            {mobileOpen && (
                <div className="lg:hidden fixed inset-0 z-40">
                    <div className="absolute inset-0 bg-slate-950/80" onClick={() => setMobileOpen(false)} />
                    <div className="absolute left-0 top-0 h-full glass-effect border-r border-slate-700/50 overflow-hidden shadow-2xl">
                        <button onClick={() => setMobileOpen(false)} className="absolute top-4 right-4 text-slate-400 hover:text-slate-200">
                            <X className="w-5 h-5" />
                        </button>
                        <SidebarContent />
                    </div>
                </div>
            )}

            {/* Desktop sidebar */}
            <div className="hidden lg:flex flex-col h-screen glass-effect border-r border-slate-700/50 flex-shrink-0 overflow-hidden">
                <SidebarContent />
            </div>
        </>
    );
}
