import React, { useEffect, useState } from 'react';
import api from '../api';
import { Users, Plus, Edit, Trash2, X, Eye, DollarSign } from 'lucide-react';

const EMPTY = { name: '', phone: '', address: '', balance: '0' };

export default function CustomersPage() {
    const [customers, setCustomers] = useState([]);
    const [meta, setMeta]           = useState({});
    const [loading, setLoading]     = useState(true);
    const [search, setSearch]       = useState('');
    const [page, setPage]           = useState(1);
    const [showModal, setShowModal] = useState(false);
    const [form, setForm]           = useState(EMPTY);
    const [editId, setEditId]       = useState(null);
    const [saving, setSaving]       = useState(false);
    const [errors, setErrors]       = useState({});
    const [viewCustomer, setViewCustomer] = useState(null);
    const [sales, setSales]         = useState([]);
    const [loadingSales, setLoadingSales] = useState(false);

    const load = async (p = 1) => {
        setLoading(true);
        try {
            const res = await api.get('/customers', { params: { page: p, search } });
            setCustomers(res.data.data);
            setMeta(res.data);
        } finally { setLoading(false); }
    };

    useEffect(() => { load(1); setPage(1); }, [search]);

    const openAdd  = () => { setForm(EMPTY); setEditId(null); setErrors({}); setShowModal(true); };
    const openEdit = (c) => { setForm({ name: c.name, phone: c.phone ?? '', address: c.address ?? '', balance: c.balance ?? '0' }); setEditId(c.id); setErrors({}); setShowModal(true); };

    const save = async () => {
        setSaving(true); setErrors({});
        try {
            if (editId) await api.put(`/customers/${editId}`, form);
            else        await api.post('/customers', form);
            setShowModal(false);
            load(page);
        } catch (err) {
            if (err.response?.status === 422) setErrors(err.response.data.errors || {});
        } finally { setSaving(false); }
    };

    const del = async (id, name) => {
        if (!confirm(`Delete customer "${name}"?`)) return;
        await api.delete(`/customers/${id}`);
        load(page);
    };

    const viewHistory = async (customer) => {
        setViewCustomer(customer);
        setLoadingSales(true);
        try {
            const res = await api.get(`/customers/${customer.id}/sales`);
            setSales(res.data);
        } finally { setLoadingSales(false); }
    };

    const f = (k) => (e) => setForm(prev => ({ ...prev, [k]: e.target.value }));

    return (
        <div className="space-y-5 animate-fade-in">
            <div className="flex items-center justify-between flex-wrap gap-3">
                <div>
                    <h2 className="text-2xl font-bold text-slate-100 flex items-center gap-2"><Users className="w-6 h-6 text-emerald-400" />Customers</h2>
                    <p className="text-slate-500 text-sm">{meta.total ?? 0} customers registered</p>
                </div>
                <button onClick={openAdd} className="flex items-center gap-2 bg-emerald-600 hover:bg-emerald-500 text-white px-4 py-2.5 rounded-xl text-sm font-medium transition active:scale-95">
                    <Plus className="w-4 h-4" /> Add Customer
                </button>
            </div>

            <div className="flex gap-3">
                <input value={search} onChange={e => setSearch(e.target.value)} placeholder="Search by name or phone…"
                    className="flex-1 bg-slate-800/60 border border-slate-600/50 text-slate-100 rounded-xl px-4 py-2.5 text-sm placeholder-slate-500 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500" />
            </div>

            <div className="glass-effect border border-slate-700/50 rounded-2xl overflow-hidden">
                <div className="overflow-x-auto">
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="text-slate-400 text-xs border-b border-slate-700/50 bg-slate-800/30">
                                {['Name', 'Phone', 'Address', 'Balance', 'Actions'].map(h => (
                                    <th key={h} className="text-left px-5 py-3 font-medium">{h}</th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {loading ? (
                                <tr><td colSpan={5} className="py-12 text-center"><div className="w-6 h-6 border-2 border-emerald-500/30 border-t-emerald-500 rounded-full animate-spin mx-auto" /></td></tr>
                            ) : customers.length === 0 ? (
                                <tr><td colSpan={5} className="py-12 text-center text-slate-500">No customers found</td></tr>
                            ) : customers.map(c => (
                                <tr key={c.id} className="border-b border-slate-700/20 hover:bg-slate-800/30 transition">
                                    <td className="px-5 py-3 text-slate-200 font-medium">{c.name}</td>
                                    <td className="px-5 py-3 text-slate-400">{c.phone || '—'}</td>
                                    <td className="px-5 py-3 text-slate-400 max-w-[160px] truncate">{c.address || '—'}</td>
                                    <td className="px-5 py-3">
                                        <span className={`font-medium ${parseFloat(c.balance) > 0 ? 'text-red-400' : 'text-emerald-400'}`}>
                                            PKR {parseFloat(c.balance).toLocaleString()}
                                        </span>
                                    </td>
                                    <td className="px-5 py-3">
                                        <div className="flex items-center gap-2">
                                            <button onClick={() => viewHistory(c)} className="p-1.5 text-slate-400 hover:text-blue-400 hover:bg-blue-900/20 rounded-lg transition"><Eye className="w-3.5 h-3.5" /></button>
                                            <button onClick={() => openEdit(c)} className="p-1.5 text-slate-400 hover:text-emerald-400 hover:bg-emerald-900/20 rounded-lg transition"><Edit className="w-3.5 h-3.5" /></button>
                                            <button onClick={() => del(c.id, c.name)} className="p-1.5 text-slate-400 hover:text-red-400 hover:bg-red-900/20 rounded-lg transition"><Trash2 className="w-3.5 h-3.5" /></button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                {meta.last_page > 1 && (
                    <div className="flex items-center justify-between px-5 py-3 border-t border-slate-700/50 text-sm text-slate-400">
                        <span>Page {meta.current_page} of {meta.last_page}</span>
                        <div className="flex gap-2">
                            <button disabled={page <= 1} onClick={() => { setPage(p => p-1); load(page-1); }} className="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 disabled:opacity-40 rounded-lg transition">Prev</button>
                            <button disabled={page >= meta.last_page} onClick={() => { setPage(p => p+1); load(page+1); }} className="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 disabled:opacity-40 rounded-lg transition">Next</button>
                        </div>
                    </div>
                )}
            </div>

            {/* Add/Edit Modal */}
            {showModal && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80">
                    <div className="glass-effect border border-slate-700/50 rounded-2xl w-full max-w-md shadow-2xl animate-fade-in">
                        <div className="flex items-center justify-between px-6 py-4 border-b border-slate-700/50">
                            <h3 className="font-semibold text-slate-100">{editId ? 'Edit Customer' : 'Add New Customer'}</h3>
                            <button onClick={() => setShowModal(false)} className="text-slate-400 hover:text-slate-200"><X className="w-5 h-5" /></button>
                        </div>
                        <div className="p-6 space-y-4">
                            {[
                                { label: 'Full Name *', key: 'name', type: 'text' },
                                { label: 'Phone',       key: 'phone', type: 'tel' },
                                { label: 'Address',     key: 'address', type: 'text' },
                                { label: 'Balance (Due)', key: 'balance', type: 'number' },
                            ].map(({ label, key, type }) => (
                                <div key={key}>
                                    <label className="block text-slate-400 text-xs mb-1">{label}</label>
                                    <input type={type} value={form[key]} onChange={f(key)}
                                        className={`w-full bg-slate-800/60 border rounded-xl px-3 py-2.5 text-slate-100 text-sm focus:outline-none focus:ring-1 transition ${errors[key] ? 'border-red-500 focus:ring-red-500' : 'border-slate-600/50 focus:border-emerald-500 focus:ring-emerald-500'}`} />
                                    {errors[key] && <p className="text-red-400 text-xs mt-1">{errors[key][0]}</p>}
                                </div>
                            ))}
                        </div>
                        <div className="flex gap-3 px-6 py-4 border-t border-slate-700/50">
                            <button onClick={() => setShowModal(false)} className="flex-1 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-sm transition">Cancel</button>
                            <button onClick={save} disabled={saving} className="flex-1 py-2 bg-emerald-600 hover:bg-emerald-500 disabled:opacity-60 text-white rounded-xl text-sm font-medium transition">
                                {saving ? 'Saving…' : 'Save'}
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* Sales History Modal */}
            {viewCustomer && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-4">
                    <div className="glass-effect border border-slate-700/50 rounded-2xl w-full max-w-2xl shadow-2xl animate-fade-in max-h-[85vh] flex flex-col">
                        <div className="flex items-center justify-between px-5 py-4 border-b border-slate-700/50">
                            <div>
                                <h3 className="font-semibold text-slate-100">{viewCustomer.name}</h3>
                                <p className="text-xs text-slate-500">Purchase History · Balance: <span className={parseFloat(viewCustomer.balance) > 0 ? 'text-red-400' : 'text-emerald-400'}>PKR {parseFloat(viewCustomer.balance).toLocaleString()}</span></p>
                            </div>
                            <button onClick={() => setViewCustomer(null)} className="text-slate-400 hover:text-slate-200"><X className="w-5 h-5" /></button>
                        </div>
                        <div className="flex-1 overflow-y-auto">
                            {loadingSales ? (
                                <div className="py-12 flex justify-center"><div className="w-6 h-6 border-2 border-emerald-500/30 border-t-emerald-500 rounded-full animate-spin" /></div>
                            ) : (
                                <table className="w-full text-sm">
                                    <thead><tr className="text-slate-400 text-xs border-b border-slate-700/50 bg-slate-800/30">
                                        <th className="text-left px-5 py-3 font-medium">Invoice</th>
                                        <th className="text-left px-4 py-3 font-medium">Date</th>
                                        <th className="text-right px-5 py-3 font-medium">Total</th>
                                        <th className="text-right px-5 py-3 font-medium">Paid</th>
                                        <th className="text-right px-5 py-3 font-medium">Status</th>
                                    </tr></thead>
                                    <tbody>
                                        {sales.map(s => (
                                            <tr key={s.id} className="border-b border-slate-700/20 hover:bg-slate-800/30">
                                                <td className="px-5 py-3 text-emerald-400 font-mono text-xs">{s.invoice_number}</td>
                                                <td className="px-4 py-3 text-slate-400">{s.sale_date}</td>
                                                <td className="px-5 py-3 text-right text-slate-200">PKR {parseFloat(s.total).toLocaleString()}</td>
                                                <td className="px-5 py-3 text-right text-slate-300">PKR {parseFloat(s.paid_amount).toLocaleString()}</td>
                                                <td className="px-5 py-3 text-right">
                                                    <span className={`text-xs px-2 py-0.5 rounded-full ${s.payment_status === 'Paid' ? 'bg-emerald-900/40 text-emerald-400' : s.payment_status === 'Partial' ? 'bg-yellow-900/40 text-yellow-400' : 'bg-red-900/40 text-red-400'}`}>{s.payment_status}</span>
                                                </td>
                                            </tr>
                                        ))}
                                        {sales.length === 0 && <tr><td colSpan={5} className="text-center py-10 text-slate-500">No sales history</td></tr>}
                                    </tbody>
                                </table>
                            )}
                        </div>
                        <div className="px-5 py-3 border-t border-slate-700/50 flex justify-between text-sm">
                            <span className="text-slate-500">Total Purchases: {sales.length}</span>
                            <span className="text-slate-300 font-medium">Total: PKR {sales.reduce((s, x) => s + parseFloat(x.total), 0).toLocaleString()}</span>
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}
