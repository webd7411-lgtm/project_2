import React, { useEffect, useState, useRef } from 'react';
import api from '../api';
import { Plus, Search, Edit, Trash2, X, Package, AlertTriangle, Barcode } from 'lucide-react';

const EMPTY = { name:'', barcode:'', category_id:'', brand_id:'', size:'', color:'', fabric:'', purchase_price:'', selling_price:'', discount:'0', quantity:'', min_stock_alert:'5', description:'' };

export default function ProductsPage() {
    const [products, setProducts]   = useState([]);
    const [categories, setCategories] = useState([]);
    const [brands, setBrands]       = useState([]);
    const [meta, setMeta]           = useState({});
    const [loading, setLoading]     = useState(true);
    const [search, setSearch]       = useState('');
    const [catFilter, setCatFilter] = useState('');
    const [brandFilter, setBrandFilter] = useState('');
    const [lowStock, setLowStock]   = useState(false);
    const [showModal, setShowModal] = useState(false);
    const [form, setForm]           = useState(EMPTY);
    const [editId, setEditId]       = useState(null);
    const [saving, setSaving]       = useState(false);
    const [page, setPage]           = useState(1);
    const [errors, setErrors]       = useState({});
    const searchRef = useRef();

    const load = async (p = page) => {
        setLoading(true);
        try {
            const params = { page: p };
            if (search)      params.search      = search;
            if (catFilter)   params.category_id = catFilter;
            if (brandFilter) params.brand_id    = brandFilter;
            if (lowStock)    params.low_stock   = 1;
            const [pRes, cRes, bRes] = await Promise.all([
                api.get('/products', { params }),
                api.get('/categories'),
                api.get('/brands'),
            ]);
            setProducts(pRes.data.data);
            setMeta(pRes.data);
            setCategories(cRes.data);
            setBrands(bRes.data);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => { load(1); setPage(1); }, [search, catFilter, brandFilter, lowStock]);

    const openAdd  = () => { setForm(EMPTY); setEditId(null); setErrors({}); setShowModal(true); };
    const openEdit = (p) => {
        setForm({ ...EMPTY, ...p, category_id: p.category_id ?? '', brand_id: p.brand_id ?? '' });
        setEditId(p.id);
        setErrors({});
        setShowModal(true);
    };

    const save = async () => {
        setSaving(true);
        setErrors({});
        try {
            if (editId) {
                await api.put(`/products/${editId}`, form);
            } else {
                await api.post('/products', form);
            }
            setShowModal(false);
            load();
        } catch (err) {
            if (err.response?.status === 422) setErrors(err.response.data.errors || {});
        } finally {
            setSaving(false);
        }
    };

    const del = async (id, name) => {
        if (!confirm(`Delete "${name}"? This cannot be undone.`)) return;
        await api.delete(`/products/${id}`);
        load();
    };

    const f = (k) => (e) => setForm(prev => ({ ...prev, [k]: e.target.value }));

    return (
        <div className="space-y-5 animate-fade-in">
            {/* Header */}
            <div className="flex items-center justify-between flex-wrap gap-3">
                <div>
                    <h2 className="text-2xl font-bold text-slate-100">Products</h2>
                    <p className="text-slate-500 text-sm">{meta.total ?? 0} products in inventory</p>
                </div>
                <button onClick={openAdd} className="flex items-center gap-2 bg-emerald-600 hover:bg-emerald-500 text-white px-4 py-2.5 rounded-xl text-sm font-medium transition-all active:scale-95">
                    <Plus className="w-4 h-4" /> Add Product
                </button>
            </div>

            {/* Filters */}
            <div className="flex flex-wrap gap-3">
                <div className="relative flex-1 min-w-48">
                    <Search className="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" />
                    <input
                        ref={searchRef} value={search} onChange={e => setSearch(e.target.value)}
                        placeholder="Search name or barcode…"
                        className="w-full bg-slate-800/60 border border-slate-600/50 text-slate-100 rounded-xl pl-10 pr-4 py-2.5 text-sm placeholder-slate-500 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                    />
                </div>
                <select value={catFilter} onChange={e => setCatFilter(e.target.value)}
                    className="bg-slate-800/60 border border-slate-600/50 text-slate-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-emerald-500">
                    <option value="">All Categories</option>
                    {categories.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}
                </select>
                <select value={brandFilter} onChange={e => setBrandFilter(e.target.value)}
                    className="bg-slate-800/60 border border-slate-600/50 text-slate-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-emerald-500">
                    <option value="">All Brands</option>
                    {brands.map(b => <option key={b.id} value={b.id}>{b.name}</option>)}
                </select>
                <label className="flex items-center gap-2 bg-slate-800/60 border border-slate-600/50 rounded-xl px-3 py-2.5 text-sm text-slate-300 cursor-pointer">
                    <input type="checkbox" checked={lowStock} onChange={e => setLowStock(e.target.checked)} className="accent-red-500" />
                    <AlertTriangle className="w-4 h-4 text-red-400" /> Low Stock
                </label>
            </div>

            {/* Table */}
            <div className="glass-effect border border-slate-700/50 rounded-2xl overflow-hidden">
                <div className="overflow-x-auto">
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="text-slate-400 text-xs border-b border-slate-700/50 bg-slate-800/30">
                                {['Product','Barcode','Category','Brand','Price','Stock','Status','Actions'].map(h => (
                                    <th key={h} className="text-left px-4 py-3 font-medium whitespace-nowrap">{h}</th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {loading ? (
                                <tr><td colSpan={8} className="text-center py-12 text-slate-500">
                                    <div className="w-6 h-6 border-2 border-emerald-500/30 border-t-emerald-500 rounded-full animate-spin mx-auto" />
                                </td></tr>
                            ) : products.length === 0 ? (
                                <tr><td colSpan={8} className="text-center py-12 text-slate-500">
                                    <Package className="w-10 h-10 mx-auto mb-2 opacity-30" />
                                    No products found
                                </td></tr>
                            ) : products.map(p => (
                                <tr key={p.id} className="border-b border-slate-700/20 hover:bg-slate-800/30 transition">
                                    <td className="px-4 py-3">
                                        <div className="font-medium text-slate-200">{p.name}</div>
                                        {p.color && <div className="text-xs text-slate-500">{p.color} · {p.size}</div>}
                                    </td>
                                    <td className="px-4 py-3 text-slate-400 font-mono text-xs">{p.barcode}</td>
                                    <td className="px-4 py-3 text-slate-400">{p.category?.name ?? '—'}</td>
                                    <td className="px-4 py-3 text-slate-400">{p.brand?.name ?? '—'}</td>
                                    <td className="px-4 py-3">
                                        <div className="text-slate-200 font-medium">PKR {parseFloat(p.selling_price).toLocaleString()}</div>
                                        <div className="text-slate-500 text-xs">Cost: PKR {parseFloat(p.purchase_price).toLocaleString()}</div>
                                    </td>
                                    <td className="px-4 py-3">
                                        <span className={`font-bold ${p.quantity <= p.min_stock_alert ? 'text-red-400' : 'text-emerald-400'}`}>{p.quantity}</span>
                                    </td>
                                    <td className="px-4 py-3">
                                        {p.quantity <= p.min_stock_alert ? (
                                            <span className="text-xs bg-red-900/40 text-red-400 px-2 py-0.5 rounded-full">Low Stock</span>
                                        ) : (
                                            <span className="text-xs bg-emerald-900/40 text-emerald-400 px-2 py-0.5 rounded-full">In Stock</span>
                                        )}
                                    </td>
                                    <td className="px-4 py-3">
                                        <div className="flex items-center gap-2">
                                            <button onClick={() => openEdit(p)} className="p-1.5 text-slate-400 hover:text-emerald-400 hover:bg-emerald-900/20 rounded-lg transition">
                                                <Edit className="w-3.5 h-3.5" />
                                            </button>
                                            <button onClick={() => del(p.id, p.name)} className="p-1.5 text-slate-400 hover:text-red-400 hover:bg-red-900/20 rounded-lg transition">
                                                <Trash2 className="w-3.5 h-3.5" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                {/* Pagination */}
                {meta.last_page > 1 && (
                    <div className="flex items-center justify-between px-5 py-3 border-t border-slate-700/50 text-sm text-slate-400">
                        <span>Page {meta.current_page} of {meta.last_page}</span>
                        <div className="flex gap-2">
                            <button disabled={page <= 1} onClick={() => { setPage(p => p-1); load(page-1); }}
                                className="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 disabled:opacity-40 rounded-lg transition">Prev</button>
                            <button disabled={page >= meta.last_page} onClick={() => { setPage(p => p+1); load(page+1); }}
                                className="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 disabled:opacity-40 rounded-lg transition">Next</button>
                        </div>
                    </div>
                )}
            </div>

            {/* Modal */}
            {showModal && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80">
                    <div className="glass-effect border border-slate-700/50 rounded-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto shadow-2xl animate-fade-in">
                        <div className="flex items-center justify-between px-6 py-4 border-b border-slate-700/50">
                            <h3 className="font-semibold text-slate-100">{editId ? 'Edit Product' : 'Add New Product'}</h3>
                            <button onClick={() => setShowModal(false)} className="text-slate-400 hover:text-slate-200 transition"><X className="w-5 h-5" /></button>
                        </div>
                        <div className="p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                            {[
                                { label:'Product Name *', key:'name', type:'text', full:true },
                                { label:'Barcode',        key:'barcode', type:'text' },
                                { label:'Size',           key:'size',    type:'text' },
                                { label:'Color',          key:'color',   type:'text' },
                                { label:'Fabric',         key:'fabric',  type:'text' },
                                { label:'Purchase Price *', key:'purchase_price', type:'number' },
                                { label:'Selling Price *',  key:'selling_price',  type:'number' },
                                { label:'Discount',         key:'discount',       type:'number' },
                                { label:'Quantity *',       key:'quantity',       type:'number' },
                                { label:'Min Stock Alert',  key:'min_stock_alert', type:'number' },
                            ].map(({ label, key, type, full }) => (
                                <div key={key} className={full ? 'md:col-span-2' : ''}>
                                    <label className="block text-slate-400 text-xs mb-1">{label}</label>
                                    <input type={type} value={form[key]} onChange={f(key)}
                                        className={`w-full bg-slate-800/60 border rounded-xl px-3 py-2.5 text-slate-100 text-sm placeholder-slate-500 focus:outline-none focus:ring-1 transition ${errors[key] ? 'border-red-500 focus:ring-red-500' : 'border-slate-600/50 focus:border-emerald-500 focus:ring-emerald-500'}`} />
                                    {errors[key] && <p className="text-red-400 text-xs mt-1">{errors[key][0]}</p>}
                                </div>
                            ))}
                            <div>
                                <label className="block text-slate-400 text-xs mb-1">Category</label>
                                <select value={form.category_id} onChange={f('category_id')}
                                    className="w-full bg-slate-800/60 border border-slate-600/50 text-slate-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-emerald-500">
                                    <option value="">— None —</option>
                                    {categories.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}
                                </select>
                            </div>
                            <div>
                                <label className="block text-slate-400 text-xs mb-1">Brand</label>
                                <select value={form.brand_id} onChange={f('brand_id')}
                                    className="w-full bg-slate-800/60 border border-slate-600/50 text-slate-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-emerald-500">
                                    <option value="">— None —</option>
                                    {brands.map(b => <option key={b.id} value={b.id}>{b.name}</option>)}
                                </select>
                            </div>
                            <div className="md:col-span-2">
                                <label className="block text-slate-400 text-xs mb-1">Description</label>
                                <textarea value={form.description} onChange={f('description')} rows={3}
                                    className="w-full bg-slate-800/60 border border-slate-600/50 text-slate-100 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-emerald-500 resize-none" />
                            </div>
                        </div>
                        <div className="flex justify-end gap-3 px-6 py-4 border-t border-slate-700/50">
                            <button onClick={() => setShowModal(false)} className="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-sm transition">Cancel</button>
                            <button onClick={save} disabled={saving}
                                className="px-5 py-2 bg-emerald-600 hover:bg-emerald-500 disabled:opacity-60 text-white rounded-xl text-sm font-medium transition active:scale-95">
                                {saving ? 'Saving…' : (editId ? 'Update Product' : 'Add Product')}
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}
