import React, { useEffect, useState } from 'react';
import api from '../api';
import {
    TrendingUp, Package, Users, AlertTriangle, DollarSign,
    ShoppingBag, Calendar, BarChart2, RefreshCw
} from 'lucide-react';

function KpiCard({ title, value, sub, icon: Icon, color, currency = 'PKR' }) {
    const colorMap = {
        emerald: 'bg-emerald-900/30 border-emerald-700/40 text-emerald-400',
        gold:    'bg-yellow-900/30 border-yellow-700/40 text-yellow-400',
        blue:    'bg-blue-900/30 border-blue-700/40 text-blue-400',
        red:     'bg-red-900/30 border-red-700/40 text-red-400',
        purple:  'bg-purple-900/30 border-purple-700/40 text-purple-400',
        teal:    'bg-teal-900/30 border-teal-700/40 text-teal-400',
    };
    return (
        <div className={`rounded-2xl border glass-effect p-5 ${colorMap[color]} transition-transform hover:-translate-y-0.5 duration-200`}>
            <div className="flex items-start justify-between mb-3">
                <p className="text-slate-400 text-sm font-medium">{title}</p>
                <div className="w-9 h-9 rounded-xl flex items-center justify-center bg-slate-800/60">
                    <Icon className="w-4 h-4" />
                </div>
            </div>
            <p className="text-2xl font-bold text-slate-100">
                {typeof value === 'number' && !Number.isInteger(value)
                    ? `${currency} ${value.toLocaleString('en-PK', { minimumFractionDigits: 2 })}`
                    : (typeof value === 'number' ? value.toLocaleString() : value)}
            </p>
            {sub && <p className="text-slate-500 text-xs mt-1">{sub}</p>}
        </div>
    );
}

function SimpleBarChart({ data, labelKey, valueKey, color = '#10b981' }) {
    if (!data?.length) return <div className="text-slate-500 text-sm text-center py-8">No data available</div>;
    const max = Math.max(...data.map(d => parseFloat(d[valueKey]) || 0));
    return (
        <div className="flex items-end gap-1.5 h-36 w-full">
            {data.map((item, i) => {
                const pct = max > 0 ? ((parseFloat(item[valueKey]) || 0) / max) * 100 : 0;
                return (
                    <div key={i} className="flex-1 flex flex-col items-center gap-1 group" title={`${item[labelKey]}: ${item[valueKey]}`}>
                        <div className="w-full rounded-t-sm transition-all duration-300" style={{ height: `${Math.max(pct, 2)}%`, background: color, opacity: 0.85 }} />
                        <span className="text-slate-500 text-[9px] truncate max-w-full">{String(item[labelKey]).slice(-5)}</span>
                    </div>
                );
            })}
        </div>
    );
}

export default function DashboardPage() {
    const [data, setData]       = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError]     = useState('');

    const load = async () => {
        setLoading(true);
        try {
            const res = await api.get('/dashboard');
            setData(res.data);
        } catch {
            setError('Failed to load dashboard data');
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => { load(); }, []);

    if (loading) return (
        <div className="flex items-center justify-center h-64">
            <div className="w-8 h-8 border-2 border-emerald-500/30 border-t-emerald-500 rounded-full animate-spin" />
        </div>
    );

    if (error) return (
        <div className="text-red-400 text-center py-12">{error}</div>
    );

    return (
        <div className="space-y-6 animate-fade-in">
            {/* Header */}
            <div className="flex items-center justify-between">
                <div>
                    <h2 className="text-2xl font-bold text-slate-100">Dashboard</h2>
                    <p className="text-slate-500 text-sm mt-0.5">{new Date().toLocaleDateString('en-PK', { weekday:'long', year:'numeric', month:'long', day:'numeric' })}</p>
                </div>
                <button onClick={load} className="flex items-center gap-2 px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-sm transition">
                    <RefreshCw className="w-4 h-4" /> Refresh
                </button>
            </div>

            {/* KPI Cards */}
            <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <KpiCard title="Today's Sales"    value={data.today_sales}    icon={DollarSign}   color="emerald" sub="Today's Revenue" />
                <KpiCard title="Monthly Sales"    value={data.monthly_sales}  icon={Calendar}     color="blue"    sub="This month's total" />
                <KpiCard title="Total Products"   value={data.total_products} icon={Package}      color="purple"  sub="In inventory" />
                <KpiCard title="Low Stock Items"  value={data.low_stock}      icon={AlertTriangle} color="red"   sub="Need restocking" />
                <KpiCard title="Total Customers"  value={data.total_customers} icon={Users}       color="teal"   sub="Registered" />
                <KpiCard title="Today's Profit"   value={data.today_profit}   icon={TrendingUp}   color="gold"   sub="Revenue - COGS" />
                <KpiCard title="Today's Paid"     value={data.today_paid}     icon={ShoppingBag}  color="emerald" sub="Cash collected" />
                <KpiCard title="Active Sales"     value={data.recent_sales?.length ?? 0} icon={BarChart2} color="blue" sub="Recent transactions" />
            </div>

            {/* Charts Row */}
            <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div className="glass-effect border border-slate-700/50 rounded-2xl p-5">
                    <h3 className="text-slate-200 font-semibold mb-4 text-sm">Daily Sales (Last 7 Days)</h3>
                    <SimpleBarChart data={data.daily_sales_chart} labelKey="sale_date" valueKey="total" color="#10b981" />
                </div>
                <div className="glass-effect border border-slate-700/50 rounded-2xl p-5">
                    <h3 className="text-slate-200 font-semibold mb-4 text-sm">Monthly Sales (Last 12 Months)</h3>
                    <SimpleBarChart data={data.monthly_sales_chart} labelKey="month" valueKey="total" color="#c5a84e" />
                </div>
            </div>

            {/* Tables Row */}
            <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
                {/* Recent Sales */}
                <div className="glass-effect border border-slate-700/50 rounded-2xl overflow-hidden">
                    <div className="px-5 py-4 border-b border-slate-700/50">
                        <h3 className="text-slate-200 font-semibold text-sm">Recent Sales</h3>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="text-slate-500 text-xs border-b border-slate-700/30">
                                    <th className="text-left px-5 py-3 font-medium">Invoice</th>
                                    <th className="text-left px-3 py-3 font-medium">Customer</th>
                                    <th className="text-right px-5 py-3 font-medium">Total</th>
                                    <th className="text-right px-5 py-3 font-medium">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                {data.recent_sales?.map(sale => (
                                    <tr key={sale.id} className="border-b border-slate-700/20 hover:bg-slate-800/30 transition">
                                        <td className="px-5 py-3 text-emerald-400 font-mono text-xs">{sale.invoice_number}</td>
                                        <td className="px-3 py-3 text-slate-300">{sale.customer?.name ?? 'Walk-in'}</td>
                                        <td className="px-5 py-3 text-right text-slate-200">PKR {parseFloat(sale.total).toLocaleString()}</td>
                                        <td className="px-5 py-3 text-right">
                                            <span className={`text-xs px-2 py-0.5 rounded-full font-medium ${
                                                sale.payment_status === 'Paid' ? 'bg-emerald-900/40 text-emerald-400' :
                                                sale.payment_status === 'Partial' ? 'bg-yellow-900/40 text-yellow-400' :
                                                'bg-red-900/40 text-red-400'
                                            }`}>{sale.payment_status}</span>
                                        </td>
                                    </tr>
                                ))}
                                {!data.recent_sales?.length && (
                                    <tr><td colSpan={4} className="text-center text-slate-500 py-8 text-sm">No sales yet today</td></tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>

                {/* Best Selling */}
                <div className="glass-effect border border-slate-700/50 rounded-2xl overflow-hidden">
                    <div className="px-5 py-4 border-b border-slate-700/50">
                        <h3 className="text-slate-200 font-semibold text-sm">Best Selling Products (This Month)</h3>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="text-slate-500 text-xs border-b border-slate-700/30">
                                    <th className="text-left px-5 py-3 font-medium">#</th>
                                    <th className="text-left px-3 py-3 font-medium">Product</th>
                                    <th className="text-right px-5 py-3 font-medium">Qty Sold</th>
                                    <th className="text-right px-5 py-3 font-medium">Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                {data.best_selling?.map((p, i) => (
                                    <tr key={i} className="border-b border-slate-700/20 hover:bg-slate-800/30 transition">
                                        <td className="px-5 py-3 text-slate-500 font-bold">{i + 1}</td>
                                        <td className="px-3 py-3 text-slate-300">{p.name}</td>
                                        <td className="px-5 py-3 text-right text-slate-200">{p.total_qty}</td>
                                        <td className="px-5 py-3 text-right text-gold-400 font-medium">PKR {parseFloat(p.total_revenue).toLocaleString()}</td>
                                    </tr>
                                ))}
                                {!data.best_selling?.length && (
                                    <tr><td colSpan={4} className="text-center text-slate-500 py-8 text-sm">No data this month</td></tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    );
}
