import React, { useEffect, useState } from 'react';
import api from '../api';
import { Settings, Save, CheckCircle } from 'lucide-react';

export default function SettingsPage() {
    const [form, setForm] = useState({ shop_name:'', shop_phone:'', shop_address:'', currency:'PKR', tax_rate:'0', invoice_footer:'' });
    const [loading, setLoading] = useState(true);
    const [saving, setSaving]   = useState(false);
    const [saved, setSaved]     = useState(false);

    useEffect(() => {
        api.get('/settings').then(res => {
            setForm(prev => ({ ...prev, ...res.data }));
            setLoading(false);
        });
    }, []);

    const save = async (e) => {
        e.preventDefault();
        setSaving(true);
        try {
            await api.post('/settings', form);
            setSaved(true);
            setTimeout(() => setSaved(false), 3000);
        } finally { setSaving(false); }
    };

    const f = (k) => (e) => setForm(prev => ({ ...prev, [k]: e.target.value }));

    if (loading) return <div className="flex justify-center py-12"><div className="w-6 h-6 border-2 border-emerald-500/30 border-t-emerald-500 rounded-full animate-spin" /></div>;

    return (
        <div className="space-y-5 animate-fade-in max-w-2xl">
            <div className="flex items-center justify-between">
                <div>
                    <h2 className="text-2xl font-bold text-slate-100 flex items-center gap-2"><Settings className="w-6 h-6 text-emerald-400" /> Settings</h2>
                    <p className="text-slate-500 text-sm">Manage shop configuration and preferences</p>
                </div>
                {saved && (
                    <div className="flex items-center gap-2 text-emerald-400 text-sm">
                        <CheckCircle className="w-4 h-4" /> Settings saved!
                    </div>
                )}
            </div>

            <form onSubmit={save} className="glass-effect border border-slate-700/50 rounded-2xl p-6 space-y-5">
                <h3 className="text-slate-300 font-semibold border-b border-slate-700/50 pb-3">Shop Information</h3>
                {[
                    { label: 'Shop Name',    key: 'shop_name',    type: 'text' },
                    { label: 'Phone',        key: 'shop_phone',   type: 'tel' },
                    { label: 'Address',      key: 'shop_address', type: 'text' },
                    { label: 'Currency',     key: 'currency',     type: 'text' },
                    { label: 'Tax Rate (%)', key: 'tax_rate',     type: 'number' },
                ].map(({ label, key, type }) => (
                    <div key={key}>
                        <label className="block text-slate-400 text-xs mb-1.5">{label}</label>
                        <input type={type} value={form[key] ?? ''} onChange={f(key)}
                            className="w-full bg-slate-800/60 border border-slate-600/50 text-slate-100 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition" />
                    </div>
                ))}
                <div>
                    <label className="block text-slate-400 text-xs mb-1.5">Invoice Footer Message</label>
                    <textarea rows={3} value={form.invoice_footer ?? ''} onChange={f('invoice_footer')}
                        className="w-full bg-slate-800/60 border border-slate-600/50 text-slate-100 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 resize-none" />
                </div>
                <button type="submit" disabled={saving}
                    className="flex items-center gap-2 px-6 py-3 bg-emerald-600 hover:bg-emerald-500 disabled:opacity-60 text-white font-semibold rounded-xl transition active:scale-95 text-sm">
                    <Save className="w-4 h-4" /> {saving ? 'Saving…' : 'Save Settings'}
                </button>
            </form>
        </div>
    );
}
