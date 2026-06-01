import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Save } from 'lucide-react';

import AppLayout from '../../Layouts/AppLayout';

const emptyCertificado = {
    codigo: '',
    referencia: '',
    tipo: '',
    fechaEmision: '',
    estado: 'pendiente',
    entregadoA: '',
    observacion: '',
};

function CertificadosForm({ certificado, mode }) {
    const form = useForm(certificado ?? emptyCertificado);
    const title = mode === 'edit' ? 'Editar certificado' : 'Nuevo certificado';

    const handleSubmit = (event) => {
        event.preventDefault();

        if (mode === 'edit') {
            form.put(`/certificados/${certificado.id}`);
            return;
        }

        form.post('/certificados');
    };

    return (
        <>
            <Head title={title} />

            <div className="mx-auto max-w-3xl space-y-6">
                <section className="flex items-center gap-4">
                    <Link href="/certificados" className="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-gray-200 text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                        <ArrowLeft className="h-5 w-5" />
                    </Link>
                    <div>
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">{title}</h1>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">Alta y edicion documental para el modulo de certificados.</p>
                    </div>
                </section>

                <form onSubmit={handleSubmit} className="space-y-5 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <div className="grid gap-4 md:grid-cols-2">
                        <label className="space-y-2">
                            <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Codigo</span>
                            <input value={form.data.codigo} onChange={(event) => form.setData('codigo', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" required />
                            {form.errors.codigo && <p className="text-sm text-rose-600 dark:text-rose-300">{form.errors.codigo}</p>}
                        </label>

                        <label className="space-y-2">
                            <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Estado</span>
                            <select value={form.data.estado} onChange={(event) => form.setData('estado', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100">
                                <option value="pendiente">Pendiente</option>
                                <option value="emitido">Emitido</option>
                                <option value="entregado">Entregado</option>
                                <option value="anulado">Anulado</option>
                            </select>
                            {form.errors.estado && <p className="text-sm text-rose-600 dark:text-rose-300">{form.errors.estado}</p>}
                        </label>

                        <label className="space-y-2 md:col-span-2">
                            <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Referencia</span>
                            <input value={form.data.referencia} onChange={(event) => form.setData('referencia', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" required />
                            {form.errors.referencia && <p className="text-sm text-rose-600 dark:text-rose-300">{form.errors.referencia}</p>}
                        </label>

                        <label className="space-y-2">
                            <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Tipo</span>
                            <input value={form.data.tipo} onChange={(event) => form.setData('tipo', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" required />
                            {form.errors.tipo && <p className="text-sm text-rose-600 dark:text-rose-300">{form.errors.tipo}</p>}
                        </label>

                        <label className="space-y-2">
                            <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Fecha de emision</span>
                            <input type="date" value={form.data.fechaEmision} onChange={(event) => form.setData('fechaEmision', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" required />
                            {form.errors.fechaEmision && <p className="text-sm text-rose-600 dark:text-rose-300">{form.errors.fechaEmision}</p>}
                        </label>

                        <label className="space-y-2 md:col-span-2">
                            <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Entregado a</span>
                            <input value={form.data.entregadoA || ''} onChange={(event) => form.setData('entregadoA', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" />
                            {form.errors.entregadoA && <p className="text-sm text-rose-600 dark:text-rose-300">{form.errors.entregadoA}</p>}
                        </label>

                        <label className="space-y-2 md:col-span-2">
                            <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Observacion</span>
                            <textarea rows="4" value={form.data.observacion || ''} onChange={(event) => form.setData('observacion', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" />
                            {form.errors.observacion && <p className="text-sm text-rose-600 dark:text-rose-300">{form.errors.observacion}</p>}
                        </label>
                    </div>

                    <div className="flex flex-wrap justify-end gap-3 pt-2">
                        <Link href="/certificados" className="rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                            Cancelar
                        </Link>
                        <button type="submit" disabled={form.processing} className="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-70">
                            <Save className="h-4 w-4" />
                            {form.processing ? 'Guardando...' : mode === 'edit' ? 'Guardar cambios' : 'Guardar certificado'}
                        </button>
                    </div>
                </form>
            </div>
        </>
    );
}

CertificadosForm.layout = (page) => <AppLayout>{page}</AppLayout>;

export default CertificadosForm;