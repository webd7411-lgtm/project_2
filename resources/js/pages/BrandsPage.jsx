import React, { useEffect, useState } from 'react';
import api from '../api';
import { Plus, Edit, Trash2, X, Layers } from 'lucide-react';

export default function BrandsPage() {
    const [items, setItems]         = useState([]);
    const [loading, setLoading]     = useState(true);
    const [showModal, setShowModal] = useState(false);
    const [name, setName]           = useState('');
    const [editId, setEditId]       = useState(null);
    const [error, setError]         = useState('');
    const [saving, setSaving]       = useState(false);

    const load = async () => {
        setLoading(true);
        try { const r = await api.get('/brands'); setItems(r.data); }
        finally { setLoading(false); }
    };
    useEffect(() => { load(); }, []);

    const openAdd  = () => { setName(''); setEditId(null); setError(''); setShowModal(true); };
    const openEdit = (item) => { setName(item.name); setEditId(item.id); setError(''); setShowModal(true); };

    const save = async () => {
        if (!name.trim()) { setError('Name is required'); return; }
        setSaving(true);
        try {
            if (editId) await api.put(`/brands/${editId}`, { name });
            else        await api.post('/brands', { name });
            setShowModal(false);
            load();
        } catch (err) {
            setError(err.response?.data?.errors?.name?.[0] || 'Failed to save');
        } finally { setSaving(false); }
    };

    const del = async (id, n) => {
        if (!confirm(`Delete brand "${n}"?`)) return;
        await api.delete(`/brands/${id}`);
        load();
    };

    return (
        <div className="space-y-5 animate-fade-in">
            <div className="flex items-center justify-between">
                <div>
                    <h2 className="text-2xl font-bold text-slate-100 flex items-center gap-2">
                        <Layers className="w-6 h-6 text-emerald-400" /> Brands
                    </h2>
                    <p className="text-slate-500 text-sm">{items.length} brands registered</p>
                </div>
                <button onClick={openAdd} className="flex items-center gap-2 bg-emerald-600 hover:bg-emerald-500 text-white px-4 py-2.5 rounded-xl text-sm font-medium transition active:scale-95">
                    <Plus className="w-4 h-4" /> Add Brand
                </button>
            </div>

            <div className="glass-effect border border-slate-700/50 rounded-2xl overflow-hidden">
                {loading ? (
                    <div className="py-12 flex justify-center">
                        <div className="w-6 h-6 border-2 border-emerald-500/30 border-t-emerald-500 rounded-full animate-spin" />
                    </div>
                ) : (
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="text-slate-400 text-xs border-b border-slate-700/50 bg-slate-800/30">
                                <th className="text-left px-5 py-3 font-medium">#</th>
                                <th className="text-left px-4 py-3 font-medium">Brand Name</th>
                                <th className="text-left px-4 py-3 font-medium">Products</th>
                                <th className="text-left px-5 py-3 font-medium">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            {items.map((item, i) => (
                                <tr key={item.id} className="border-b border-slate-700/20 hover:bg-slate-800/30 transition">
                                    <td className="px-5 py-3 text-slate-500">{i + 1}</td>
                                    <td className="px-4 py-3 text-slate-200 font-medium">{item.name}</td>
                                    <td className="px-4 py-3 text-slate-400">{item.products_count ?? 0}</td>
                                    <td className="px-5 py-3">
                                        <div className="flex items-center gap-2">
                                            <button onClick={() => openEdit(item)} className="p-1.5 text-slate-400 hover:text-emerald-400 hover:bg-emerald-900/20 rounded-lg transition">
                                                <Edit className="w-3.5 h-3.5" />
                                            </button>
                                            <button onClick={() => del(item.id, item.name)} className="p-1.5 text-slate-400 hover:text-red-400 hover:bg-red-900/20 rounded-lg transition">
                                                <Trash2 className="w-3.5 h-3.5" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                            {items.length === 0 && (
                                <tr><td colSpan={4} className="text-center py-12 text-slate-500">
                                    <Layers className="w-10 h-10 mx-auto mb-2 opacity-20" /> No brands yet
                                </td></tr>
                            )}
                        </tbody>
                    </table>
                )}
            </div>

            {showModal && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80">
                    <div className="glass-effect border border-slate-700/50 rounded-2xl w-full max-w-sm shadow-2xl animate-fade-in p-6">
                        <div className="flex items-center justify-between mb-5">
                            <h3 className="font-semibold text-slate-100">{editId ? 'Edit' : 'Add'} Brand</h3>
                            <button onClick={() => setShowModal(false)} className="text-slate-400 hover:text-slate-200"><X className="w-5 h-5" /></button>
                        </div>
                        <label className="block text-slate-400 text-xs mb-1.5">Brand Name *</label>
                        <input
                            value={name}
                            onChange={e => { setName(e.target.value); setError(''); }}
                            onKeyDown={e => e.key === 'Enter' && save()}
                            autoFocus
                            className={`w-full bg-slate-800/60 border rounded-xl px-4 py-3 text-slate-100 text-sm focus:outline-none focus:ring-1 mb-1 transition ${error ? 'border-red-500 focus:ring-red-500' : 'border-slate-600/50 focus:border-emerald-500 focus:ring-emerald-500'}`}
                        />
                        {error && <p className="text-red-400 text-xs mb-3">{error}</p>}
                        <div className="flex gap-3 mt-4">
                            <button onClick={() => setShowModal(false)} className="flex-1 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-sm transition">Cancel</button>
                            <button onClick={save} disabled={saving} className="flex-1 py-2 bg-emerald-600 hover:bg-emerald-500 disabled:opacity-60 text-white rounded-xl text-sm font-medium transition">
                                {saving ? 'Saving…' : 'Save'}
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}
