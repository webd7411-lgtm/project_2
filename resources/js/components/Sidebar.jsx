import React, { useState } from 'react';
import { useAuth } from '../context/AuthContext';
import { useTheme } from '../context/ThemeContext';
import {
    Scissors, LayoutDashboard, Package, Tag, Layers, Users, Truck,
    ShoppingCart, Wallet, BarChart2, Settings, LogOut,
    Sun, Moon, Menu, X, UserCog, Boxes, ClipboardList, RotateCcw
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
    const { user, logout }      = useAuth();
    const { dark, toggleTheme } = useTheme();
    const [mobileOpen, setMobileOpen] = useState(false);

    const filteredNav = navItems.filter(item =>
        item.roles.includes(user?.role)
    );

    // Mobile Sidebar Drawer Content
    const SidebarContent = () => (
        <div className="flex flex-col h-full w-64 transition-all duration-300">
            {/* Logo */}
            <div className="flex items-center gap-3 px-4 py-5 border-b border-slate-700/50">
                <div className="flex-shrink-0 w-9 h-9 rounded-xl bg-emerald-gradient flex items-center justify-center shadow-md">
                    <Scissors className="w-5 h-5 text-white" />
                </div>
                <div className="min-w-0">
                    <p className="text-sm font-bold text-gold-gradient truncate">Ali Cut Peace</p>
                    <p className="text-xs text-slate-500 truncate">Shop Manager</p>
                </div>
                <button
                    onClick={() => setMobileOpen(false)}
                    className="ml-auto text-slate-400 hover:text-slate-200 transition p-1 rounded-lg"
                >
                    <X className="w-5 h-5" />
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
                    >
                        <Icon className={`w-4 h-4 flex-shrink-0 ${activePage === key ? 'text-emerald-400' : 'text-slate-500 group-hover:text-slate-300'}`} />
                        <span className="truncate">{label}</span>
                        {activePage === key && (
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
                >
                    {dark ? <Sun className="w-4 h-4 flex-shrink-0" /> : <Moon className="w-4 h-4 flex-shrink-0" />}
                    <span>{dark ? 'Light Mode' : 'Dark Mode'}</span>
                </button>

                <div className="flex items-center gap-2 px-3 py-2">
                    <div className="w-7 h-7 rounded-full bg-emerald-600 flex items-center justify-center text-xs font-bold text-white flex-shrink-0">
                        {user?.name?.[0]?.toUpperCase()}
                    </div>
                    <div className="min-w-0 flex-1">
                        <p className="text-slate-200 text-xs font-medium truncate">{user?.name}</p>
                        <p className="text-slate-500 text-xs truncate capitalize">{user?.role}</p>
                    </div>
                </div>

                <button
                    onClick={logout}
                    className="w-full flex items-center gap-3 px-3 py-2 rounded-xl text-red-400 hover:bg-red-900/20 hover:text-red-300 transition text-sm"
                >
                    <LogOut className="w-4 h-4 flex-shrink-0" />
                    <span>Logout</span>
                </button>
            </div>
        </div>
    );

    return (
        <>
            {/* Desktop / Laptop Top Navbar (Visible on lg and above; No sidebar on laptop) */}
            <header className="hidden lg:flex w-full items-center justify-between px-4 py-2.5 glass-effect border-b border-slate-700/50 sticky top-0 z-30">
                {/* Brand */}
                <div className="flex items-center gap-3 flex-shrink-0">
                    <div className="w-8 h-8 rounded-xl bg-emerald-gradient flex items-center justify-center shadow-md">
                        <Scissors className="w-4 h-4 text-white" />
                    </div>
                    <div>
                        <p className="text-sm font-bold text-gold-gradient leading-none">Ali Cut Peace</p>
                        <p className="text-[10px] text-slate-500 leading-tight">Cloth Shop</p>
                    </div>
                </div>

                {/* Navbar Links */}
                <nav className="flex items-center gap-1 overflow-x-auto mx-4 py-1">
                    {filteredNav.map(({ key, label, icon: Icon }) => (
                        <button
                            key={key}
                            onClick={() => setActivePage(key)}
                            className={`flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium transition-all whitespace-nowrap
                                ${activePage === key
                                    ? 'bg-emerald-600/25 text-emerald-300 border border-emerald-500/30 shadow-sm'
                                    : 'text-slate-400 hover:bg-slate-800 hover:text-slate-200'
                                }`}
                        >
                            <Icon className={`w-3.5 h-3.5 ${activePage === key ? 'text-emerald-400' : 'text-slate-400'}`} />
                            <span>{label}</span>
                        </button>
                    ))}
                </nav>

                {/* Right controls */}
                <div className="flex items-center gap-2 flex-shrink-0">
                    <button
                        onClick={toggleTheme}
                        className="p-1.5 rounded-lg text-slate-400 hover:bg-slate-800 hover:text-slate-200 transition"
                        title={dark ? 'Light Mode' : 'Dark Mode'}
                    >
                        {dark ? <Sun className="w-4 h-4" /> : <Moon className="w-4 h-4" />}
                    </button>

                    <div className="flex items-center gap-2 px-2 py-1 rounded-lg bg-slate-800/60 border border-slate-700/40">
                        <div className="w-6 h-6 rounded-full bg-emerald-600 flex items-center justify-center text-xs font-bold text-white">
                            {user?.name?.[0]?.toUpperCase()}
                        </div>
                        <span className="text-xs text-slate-200 font-medium max-w-[90px] truncate">{user?.name}</span>
                        <span className="text-[10px] uppercase font-semibold text-amber-400 bg-amber-500/10 px-1.5 py-0.5 rounded border border-amber-500/20">{user?.role}</span>
                    </div>

                    <button
                        onClick={logout}
                        className="p-1.5 rounded-lg text-red-400 hover:bg-red-950/40 hover:text-red-300 transition"
                        title="Logout"
                    >
                        <LogOut className="w-4 h-4" />
                    </button>
                </div>
            </header>

            {/* Mobile Header Bar (Visible on < lg screens) */}
            <div className="lg:hidden flex items-center justify-between px-4 py-3 glass-effect border-b border-slate-700/50 sticky top-0 z-30">
                <button
                    onClick={() => setMobileOpen(true)}
                    className="p-2 rounded-xl text-slate-300 hover:bg-slate-800 transition"
                    aria-label="Open sidebar"
                >
                    <Menu className="w-5 h-5" />
                </button>

                <div className="flex items-center gap-2">
                    <div className="w-7 h-7 rounded-lg bg-emerald-gradient flex items-center justify-center">
                        <Scissors className="w-3.5 h-3.5 text-white" />
                    </div>
                    <span className="text-sm font-bold text-gold-gradient">Ali Cut Peace</span>
                </div>

                <div className="w-7 h-7 rounded-full bg-emerald-600 flex items-center justify-center text-xs font-bold text-white">
                    {user?.name?.[0]?.toUpperCase()}
                </div>
            </div>

            {/* Mobile Sidebar Overlay & Drawer */}
            {mobileOpen && (
                <div className="lg:hidden fixed inset-0 z-50">
                    <div className="absolute inset-0 bg-slate-950/80 backdrop-blur-sm transition-opacity" onClick={() => setMobileOpen(false)} />
                    <div className="absolute left-0 top-0 h-full bg-slate-900 border-r border-slate-700/50 overflow-hidden shadow-2xl animate-in slide-in-from-left duration-200">
                        <SidebarContent />
                    </div>
                </div>
            )}
        </>
    );
}
