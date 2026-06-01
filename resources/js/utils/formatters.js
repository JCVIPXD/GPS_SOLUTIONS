export function formatDate(date) {
    if (!date) {
        return '-';
    }

    return new Date(date).toLocaleDateString('es-PE');
}

export function formatCurrency(amount) {
    return new Intl.NumberFormat('es-PE', {
        style: 'currency',
        currency: 'PEN',
        minimumFractionDigits: 2,
    }).format(amount || 0);
}

export function getDaysRemaining(date) {
    if (!date) {
        return 0;
    }

    const diffTime = new Date(date) - new Date();
    return Math.ceil(diffTime / (1000 * 60 * 60 * 24));
}

export function getEstadoBadgeClass(estado) {
    const classes = {
        activo: 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/20',
        por_vencer: 'bg-amber-500/15 text-amber-300 border border-amber-500/20',
        vencido: 'bg-rose-500/15 text-rose-300 border border-rose-500/20',
        moroso: 'bg-rose-500/15 text-rose-300 border border-rose-500/20',
        suspendido: 'bg-slate-500/15 text-slate-300 border border-slate-500/20',
        congelado: 'bg-blue-500/15 text-blue-300 border border-blue-500/20',
        inactivo: 'bg-slate-500/15 text-slate-300 border border-slate-500/20',
    };

    return classes[estado] ?? 'bg-slate-500/15 text-slate-300 border border-slate-500/20';
}

export function getEstadoLabel(estado) {
    const labels = {
        activo: 'Activo',
        por_vencer: 'Por vencer',
        vencido: 'Vencido',
        moroso: 'Moroso',
        suspendido: 'Suspendido',
        congelado: 'Congelado',
        inactivo: 'Inactivo',
    };

    return labels[estado] ?? estado;
}