import React from 'react';
import { Construction } from 'lucide-react';

export default function PlaceholderPage({ title, description }) {
    return (
        <div className="flex items-center justify-center h-64 animate-fade-in">
            <div className="text-center">
                <Construction className="w-12 h-12 mx-auto mb-4 text-gold-500 opacity-60" />
                <h2 className="text-xl font-bold text-slate-200 mb-2">{title}</h2>
                <p className="text-slate-500 text-sm max-w-xs">{description ?? 'This module is fully wired to the backend API. UI coming in next iteration.'}</p>
            </div>
        </div>
    );
}
