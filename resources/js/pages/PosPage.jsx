import React, { useState, useRef, useEffect, useCallback } from 'react';
import api from '../api';
import {
    Search, Plus, Minus, Trash2, ShoppingCart, User, Tag,
    Printer, PauseCircle, PlayCircle, X, CheckCircle, AlertCircle
} from 'lucide-react';

const PAYMENT_METHODS = ['Cash', 'Card', 'Bank', 'Mixed'];

function Receipt({ sale, settings, onClose }) {
    const print = () => window.print();
    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-4">
            <div className="glass-effect border border-slate-700/50 rounded-2xl w-full max-w-sm shadow-2xl animate-fade-in">
                <div className="flex items-center justify-between px-5 py-4 border-b border-slate-700/50">
                    <h3 className="font-semibold text-slate-100">Invoice Preview</h3>
                    <button onClick={onClose} className="text-slate-400 hover:text-slate-200"><X className="w-5 h-5" /></button>
                </div>

                <div id="print-area" className="p-5 text-slate-100">
                    <div className="text-center mb-3">
                        <h2 className="font-bold text-lg">{settings?.shop_name ?? 'Ali Cut Peace'}</h2>
                        <p className="text-xs text-slate-400">{settings?.shop_address}</p>
                        <p className="text-xs text-slate-400">{settings?.shop_phone}</p>
                    </div>
                    <div className="border-t border-dashed border-slate-600 pt-3 mb-3 text-xs space-y-1">
                        <div className="flex justify-between"><span className="text-slate-400">Invoice:</span> <span className="font-mono">{sale.invoice_number}</span></div>
                        <div className="flex justify-between"><span className="text-slate-400">Date:</span> <span>{sale.sale_date}</span></div>
                        <div className="flex justify-between"><span className="text-slate-400">Customer:</span> <span>{sale.customer?.name ?? 'Walk-in'}</span></div>
                    </div>
                    <table className="w-full text-xs mb-3">
                        <thead><tr className="border-b border-slate-600"><th className="text-left py-1">Item</th><th className="text-right">Qty</th><th className="text-right">Price</th><th className="text-right">Total</th></tr></thead>
                        <tbody>
                            {sale.items?.map((item, i) => (
                                <tr key={i} className="border-b border-slate-700/30">
                                    <td className="py-1 text-slate-300">{item.product?.name}</td>
                                    <td className="text-right">{item.quantity}</td>
                                    <td className="text-right">{parseFloat(item.price).toLocaleString()}</td>
                                    <td className="text-right">{parseFloat(item.total).toLocaleString()}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    <div className="border-t border-dashed border-slate-600 pt-2 text-xs space-y-1">
                        <div className="flex justify-between"><span className="text-slate-400">Subtotal:</span><span>PKR {parseFloat(sale.subtotal).toLocaleString()}</span></div>
                        {parseFloat(sale.discount) > 0 && <div className="flex justify-between text-yellow-400"><span>Discount:</span><span>- PKR {parseFloat(sale.discount).toLocaleString()}</span></div>}
                        {parseFloat(sale.tax) > 0 && <div className="flex justify-between"><span className="text-slate-400">Tax:</span><span>PKR {parseFloat(sale.tax).toLocaleString()}</span></div>}
                        <div className="flex justify-between font-bold text-sm border-t border-slate-600 pt-1"><span>Total:</span><span>PKR {parseFloat(sale.total).toLocaleString()}</span></div>
                        <div className="flex justify-between text-emerald-400"><span>Paid:</span><span>PKR {parseFloat(sale.paid_amount).toLocaleString()}</span></div>
                        {parseFloat(sale.total) - parseFloat(sale.paid_amount) > 0 && (
                            <div className="flex justify-between text-red-400"><span>Balance:</span><span>PKR {(parseFloat(sale.total) - parseFloat(sale.paid_amount)).toLocaleString()}</span></div>
                        )}
                    </div>
                    <p className="text-center text-slate-500 text-xs mt-4 border-t border-dashed border-slate-600 pt-3">
                        {settings?.invoice_footer ?? 'Thank you for shopping with us!'}
                    </p>
                </div>

                <div className="flex gap-3 px-5 py-4 border-t border-slate-700/50">
                    <button onClick={onClose} className="flex-1 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-sm transition">Close</button>
                    <button onClick={print} className="flex-1 flex items-center justify-center gap-2 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-sm font-medium transition active:scale-95">
                        <Printer className="w-4 h-4" /> Print
                    </button>
                </div>
            </div>
        </div>
    );
}

export default function PosPage() {
    const [products, setProducts]     = useState([]);
    const [cart, setCart]             = useState([]);
    const [search, setSearch]         = useState('');
    const [customers, setCustomers]   = useState([]);
    const [customerId, setCustomerId] = useState('');
    const [discount, setDiscount]     = useState(0);
    const [tax, setTax]               = useState(0);
    const [paidAmount, setPaidAmount] = useState('');
    const [payMethod, setPayMethod]   = useState('Cash');
    const [heldSales, setHeldSales]   = useState([]);
    const [showHeld, setShowHeld]     = useState(false);
    const [settings, setSettings]     = useState({});
    const [receipt, setReceipt]       = useState(null);
    const [saving, setSaving]         = useState(false);
    const [toast, setToast]           = useState(null);
    const searchRef = useRef();

    useEffect(() => {
        Promise.all([
            api.get('/customers', { params: { page: 1 } }),
            api.get('/settings'),
            api.get('/sales/held'),
        ]).then(([c, s, h]) => {
            setCustomers(c.data.data);
            setSettings(s.data);
            setHeldSales(h.data);
            // Set tax from settings
            setTax(parseFloat(s.data.tax_rate ?? 0));
        });
    }, []);

    const searchProducts = useCallback(async (q) => {
        if (!q) { setProducts([]); return; }
        try {
            const res = await api.get('/products', { params: { search: q, page: 1 } });
            setProducts(res.data.data);
        } catch {}
    }, []);

    useEffect(() => {
        const t = setTimeout(() => searchProducts(search), 300);
        return () => clearTimeout(t);
    }, [search]);

    const addToCart = (product) => {
        if (product.quantity <= 0) { showToast('Out of stock!', 'error'); return; }
        setCart(prev => {
            const idx = prev.findIndex(i => i.product_id === product.id);
            if (idx >= 0) {
                const updated = [...prev];
                if (updated[idx].quantity >= product.quantity) { showToast('Insufficient stock', 'error'); return prev; }
                updated[idx] = { ...updated[idx], quantity: updated[idx].quantity + 1 };
                return updated;
            }
            return [...prev, {
                product_id: product.id, name: product.name,
                price: parseFloat(product.selling_price),
                discount: parseFloat(product.discount ?? 0),
                quantity: 1, stock: product.quantity,
            }];
        });
        setSearch('');
        setProducts([]);
        searchRef.current?.focus();
    };

    const updateQty = (idx, qty) => {
        if (qty < 1) { removeItem(idx); return; }
        setCart(prev => {
            const updated = [...prev];
            if (qty > updated[idx].stock) { showToast('Exceeds available stock', 'error'); return prev; }
            updated[idx] = { ...updated[idx], quantity: qty };
            return updated;
        });
    };

    const removeItem = (idx) => setCart(prev => prev.filter((_, i) => i !== idx));

    const subtotal = cart.reduce((s, i) => s + (i.price - i.discount) * i.quantity, 0);
    const totalAmt  = Math.max(0, subtotal - discount + tax);
    const balance   = totalAmt - (parseFloat(paidAmount) || 0);

    const showToast = (msg, type = 'success') => {
        setToast({ msg, type });
        setTimeout(() => setToast(null), 3000);
    };

    const submitSale = async (hold = false) => {
        if (cart.length === 0) { showToast('Cart is empty', 'error'); return; }
        if (!hold && parseFloat(paidAmount) < 0) { showToast('Invalid paid amount', 'error'); return; }
        setSaving(true);
        try {
            const res = await api.post('/sales', {
                customer_id:    customerId || null,
                sale_date:      new Date().toISOString().slice(0, 10),
                discount,
                tax,
                paid_amount:    hold ? 0 : (parseFloat(paidAmount) || 0),
                payment_method: payMethod,
                is_held:        hold,
                hold_reference: hold ? `HOLD-${Date.now()}` : null,
                items:          cart.map(i => ({ product_id: i.product_id, quantity: i.quantity, price: i.price, discount: i.discount })),
            });
            showToast(hold ? 'Invoice held!' : 'Sale completed!');
            if (!hold) setReceipt(res.data);
            setCart([]);
            setDiscount(0);
            setPaidAmount('');
            setCustomerId('');
        } catch (err) {
            showToast(err.response?.data?.message || 'Sale failed', 'error');
        } finally {
            setSaving(false);
        }
    };

    const resumeHeld = async (sale) => {
        const full = await api.get(`/sales/${sale.id}`);
        const s    = full.data;
        setCart(s.items.map(i => ({
            product_id: i.product_id, name: i.product?.name,
            price: parseFloat(i.price), discount: parseFloat(i.discount),
            quantity: i.quantity, stock: i.quantity + 999,
        })));
        setCustomerId(s.customer_id ?? '');
        await api.delete(`/sales/${sale.id}`);
        setHeldSales(prev => prev.filter(h => h.id !== sale.id));
        setShowHeld(false);
        showToast('Invoice resumed');
    };

    return (
        <div className="flex gap-4 h-[calc(100vh-7rem)] animate-fade-in">
            {/* Toast */}
            {toast && (
                <div className={`fixed top-5 right-5 z-50 flex items-center gap-2 px-4 py-3 rounded-xl shadow-xl text-sm font-medium animate-fade-in
                    ${toast.type === 'error' ? 'bg-red-900 text-red-200 border border-red-700' : 'bg-emerald-900 text-emerald-200 border border-emerald-700'}`}>
                    {toast.type === 'error' ? <AlertCircle className="w-4 h-4" /> : <CheckCircle className="w-4 h-4" />}
                    {toast.msg}
                </div>
            )}

            {/* Left — Product search */}
            <div className="flex-1 flex flex-col gap-3 overflow-hidden">
                <div className="flex items-center gap-3">
                    <div className="relative flex-1">
                        <Search className="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" />
                        <input
                            ref={searchRef}
                            value={search}
                            onChange={e => setSearch(e.target.value)}
                            placeholder="Search product or scan barcode…"
                            className="w-full bg-slate-800/60 border border-slate-600/50 text-slate-100 rounded-xl pl-10 pr-4 py-3 text-sm placeholder-slate-500 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                        />
                    </div>
                    <button onClick={() => { setShowHeld(true); api.get('/sales/held').then(r => setHeldSales(r.data)); }}
                        className="flex items-center gap-2 px-4 py-3 bg-yellow-700/30 hover:bg-yellow-700/50 border border-yellow-700/50 text-yellow-300 rounded-xl text-sm transition">
                        <PauseCircle className="w-4 h-4" /> Held ({heldSales.length})
                    </button>
                </div>

                {/* Product results */}
                <div className="flex-1 overflow-y-auto">
                    {products.length > 0 ? (
                        <div className="grid grid-cols-2 xl:grid-cols-3 gap-3">
                            {products.map(p => (
                                <button key={p.id} onClick={() => addToCart(p)}
                                    className="glass-effect border border-slate-700/50 rounded-xl p-3 text-left hover:border-emerald-600/50 hover:bg-emerald-900/10 transition group">
                                    <p className="font-medium text-slate-200 text-sm truncate group-hover:text-emerald-300">{p.name}</p>
                                    <p className="text-xs text-slate-500 mt-0.5">{p.category?.name} · Stock: <span className={p.quantity <= p.min_stock_alert ? 'text-red-400' : 'text-emerald-400'}>{p.quantity}</span></p>
                                    <p className="text-emerald-400 font-semibold text-sm mt-1">PKR {parseFloat(p.selling_price).toLocaleString()}</p>
                                </button>
                            ))}
                        </div>
                    ) : (
                        <div className="flex items-center justify-center h-full text-slate-600">
                            <div className="text-center">
                                <ShoppingCart className="w-12 h-12 mx-auto mb-3 opacity-20" />
                                <p className="text-sm">Search for products to add to cart</p>
                            </div>
                        </div>
                    )}
                </div>

                {/* Cart */}
                {cart.length > 0 && (
                    <div className="glass-effect border border-slate-700/50 rounded-2xl overflow-hidden max-h-64">
                        <div className="px-4 py-3 border-b border-slate-700/50 flex items-center justify-between">
                            <h3 className="text-sm font-semibold text-slate-200">Cart ({cart.length} items)</h3>
                            <button onClick={() => setCart([])} className="text-xs text-red-400 hover:text-red-300 transition flex items-center gap-1">
                                <Trash2 className="w-3 h-3" /> Clear
                            </button>
                        </div>
                        <div className="overflow-y-auto max-h-44">
                            <table className="w-full text-sm">
                                <tbody>
                                    {cart.map((item, idx) => (
                                        <tr key={idx} className="border-b border-slate-700/20 hover:bg-slate-800/30">
                                            <td className="px-4 py-2 text-slate-300 truncate max-w-[180px]">{item.name}</td>
                                            <td className="px-2 py-2">
                                                <div className="flex items-center gap-1.5">
                                                    <button onClick={() => updateQty(idx, item.quantity - 1)} className="w-6 h-6 rounded-md bg-slate-700 hover:bg-slate-600 flex items-center justify-center text-slate-300 transition"><Minus className="w-3 h-3" /></button>
                                                    <span className="w-8 text-center text-slate-100 font-medium">{item.quantity}</span>
                                                    <button onClick={() => updateQty(idx, item.quantity + 1)} className="w-6 h-6 rounded-md bg-slate-700 hover:bg-slate-600 flex items-center justify-center text-slate-300 transition"><Plus className="w-3 h-3" /></button>
                                                </div>
                                            </td>
                                            <td className="px-2 py-2 text-right text-slate-200 font-medium whitespace-nowrap">PKR {((item.price - item.discount) * item.quantity).toLocaleString()}</td>
                                            <td className="px-3 py-2">
                                                <button onClick={() => removeItem(idx)} className="text-slate-500 hover:text-red-400 transition"><X className="w-3.5 h-3.5" /></button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}
            </div>

            {/* Right — Checkout panel */}
            <div className="w-72 flex flex-col gap-3 flex-shrink-0">
                <div className="glass-effect border border-slate-700/50 rounded-2xl p-4 flex-1 overflow-y-auto space-y-4">
                    {/* Customer */}
                    <div>
                        <label className="block text-slate-400 text-xs mb-1.5 flex items-center gap-1"><User className="w-3 h-3" /> Customer</label>
                        <select value={customerId} onChange={e => setCustomerId(e.target.value)}
                            className="w-full bg-slate-800/60 border border-slate-600/50 text-slate-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-emerald-500">
                            <option value="">Walk-in Customer</option>
                            {customers.map(c => <option key={c.id} value={c.id}>{c.name} {c.phone ? `(${c.phone})` : ''}</option>)}
                        </select>
                    </div>

                    {/* Payment method */}
                    <div>
                        <label className="block text-slate-400 text-xs mb-1.5">Payment Method</label>
                        <div className="grid grid-cols-2 gap-1.5">
                            {PAYMENT_METHODS.map(m => (
                                <button key={m} onClick={() => setPayMethod(m)}
                                    className={`py-2 rounded-xl text-xs font-medium transition border ${payMethod === m ? 'bg-emerald-600 border-emerald-500 text-white' : 'bg-slate-800/60 border-slate-600/50 text-slate-400 hover:text-slate-200'}`}>
                                    {m}
                                </button>
                            ))}
                        </div>
                    </div>

                    {/* Discount & Tax */}
                    <div className="grid grid-cols-2 gap-2">
                        <div>
                            <label className="block text-slate-400 text-xs mb-1"><Tag className="w-3 h-3 inline mr-1" />Discount</label>
                            <input type="number" value={discount} onChange={e => setDiscount(parseFloat(e.target.value) || 0)} min={0}
                                className="w-full bg-slate-800/60 border border-slate-600/50 text-slate-100 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-emerald-500" />
                        </div>
                        <div>
                            <label className="block text-slate-400 text-xs mb-1">Tax (PKR)</label>
                            <input type="number" value={tax} onChange={e => setTax(parseFloat(e.target.value) || 0)} min={0}
                                className="w-full bg-slate-800/60 border border-slate-600/50 text-slate-100 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-emerald-500" />
                        </div>
                    </div>

                    {/* Totals */}
                    <div className="glass-effect border border-slate-700/50 rounded-xl p-3 space-y-1.5 text-sm">
                        <div className="flex justify-between text-slate-400"><span>Subtotal</span><span>PKR {subtotal.toLocaleString()}</span></div>
                        <div className="flex justify-between text-yellow-400"><span>Discount</span><span>- PKR {discount.toLocaleString()}</span></div>
                        <div className="flex justify-between text-slate-400"><span>Tax</span><span>+ PKR {tax.toLocaleString()}</span></div>
                        <div className="flex justify-between text-slate-100 font-bold border-t border-slate-700 pt-1.5 text-base"><span>Total</span><span>PKR {totalAmt.toLocaleString()}</span></div>
                    </div>

                    {/* Paid Amount */}
                    <div>
                        <label className="block text-slate-400 text-xs mb-1.5">Paid Amount</label>
                        <input
                            type="number" value={paidAmount} onChange={e => setPaidAmount(e.target.value)} min={0}
                            placeholder={`PKR ${totalAmt.toLocaleString()}`}
                            className="w-full bg-slate-800/60 border border-slate-600/50 text-slate-100 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                        />
                        {balance > 0 && (
                            <p className="text-red-400 text-xs mt-1">Balance due: PKR {balance.toLocaleString()}</p>
                        )}
                        {balance < 0 && (
                            <p className="text-emerald-400 text-xs mt-1">Change: PKR {Math.abs(balance).toLocaleString()}</p>
                        )}
                    </div>
                </div>

                {/* Action buttons */}
                <div className="space-y-2">
                    <button onClick={() => submitSale(false)} disabled={saving || cart.length === 0}
                        className="w-full py-3 bg-emerald-600 hover:bg-emerald-500 disabled:opacity-50 text-white font-semibold rounded-xl transition active:scale-95 text-sm">
                        {saving ? 'Processing…' : '✓ Complete Sale'}
                    </button>
                    <button onClick={() => submitSale(true)} disabled={saving || cart.length === 0}
                        className="w-full py-2.5 bg-yellow-700/30 hover:bg-yellow-700/50 border border-yellow-700/50 text-yellow-300 disabled:opacity-50 rounded-xl transition text-sm flex items-center justify-center gap-2">
                        <PauseCircle className="w-4 h-4" /> Hold Invoice
                    </button>
                </div>
            </div>

            {/* Held Sales Modal */}
            {showHeld && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-4">
                    <div className="glass-effect border border-slate-700/50 rounded-2xl w-full max-w-md shadow-2xl animate-fade-in">
                        <div className="flex items-center justify-between px-5 py-4 border-b border-slate-700/50">
                            <h3 className="font-semibold text-slate-100">Held Invoices ({heldSales.length})</h3>
                            <button onClick={() => setShowHeld(false)} className="text-slate-400 hover:text-slate-200"><X className="w-5 h-5" /></button>
                        </div>
                        <div className="p-4 space-y-2 max-h-96 overflow-y-auto">
                            {heldSales.length === 0 && <p className="text-slate-500 text-sm text-center py-6">No held invoices</p>}
                            {heldSales.map(sale => (
                                <div key={sale.id} className="flex items-center justify-between bg-slate-800/50 rounded-xl px-4 py-3">
                                    <div>
                                        <p className="text-slate-200 text-sm font-medium">{sale.invoice_number}</p>
                                        <p className="text-slate-500 text-xs">{sale.customer?.name ?? 'Walk-in'} · {sale.sale_date}</p>
                                    </div>
                                    <button onClick={() => resumeHeld(sale)}
                                        className="flex items-center gap-1.5 px-3 py-1.5 bg-emerald-700/30 hover:bg-emerald-700/50 text-emerald-300 rounded-lg text-xs transition">
                                        <PlayCircle className="w-3.5 h-3.5" /> Resume
                                    </button>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            )}

            {/* Receipt Modal */}
            {receipt && <Receipt sale={receipt} settings={settings} onClose={() => setReceipt(null)} />}
        </div>
    );
}
