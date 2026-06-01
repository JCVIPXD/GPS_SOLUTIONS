import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Save } from 'lucide-react';

import AppLayout from '../../Layouts/AppLayout';

const emptyCliente = {
    razonSocial: '',
    ruc: '',
    dni: '',
    direccion: '',
    telefono: '',
    correo: '',
    contactoPagos: '',
    estado: 'activo',
};

function ClientesForm({ cliente, mode }) {
    const form = useForm(cliente ?? emptyCliente);

    const title = mode === 'edit' ? 'Editar cliente' : 'Nuevo cliente';

    const handleSubmit = (event) => {
        event.preventDefault();
    };

    return (
        <>
            <Head title={title} />

            <div className="mx-auto max-w-2xl space-y-6">
                <section className="flex items-center gap-4">
                    <Link href="/clientes" className="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-gray-200 text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                        <ArrowLeft className="h-5 w-5" />
                    </Link>
                    <div>
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">{title}</h1>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">Formulario alineado al frontend original.</p>
                    </div>
                </section>

                <form onSubmit={handleSubmit} className="space-y-4 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <div className="grid gap-4 md:grid-cols-2">
                        <div className="md:col-span-2">
                            <label className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Razon social</label>
                            <input value={form.data.razonSocial} onChange={(event) => form.setData('razonSocial', event.target.value)} className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" />
                        </div>

                        <div>
                            <label className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">RUC</label>
                            <input value={form.data.ruc || ''} onChange={(event) => form.setData('ruc', event.target.value)} className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" />
                        </div>

                        <div>
                            <label className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">DNI</label>
                            <input value={form.data.dni || ''} onChange={(event) => form.setData('dni', event.target.value)} className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" />
                        </div>

                        <div className="md:col-span-2">
                            <label className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Direccion</label>
                            <input value={form.data.direccion || ''} onChange={(event) => form.setData('direccion', event.target.value)} className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" />
                        </div>

                        <div>
                            <label className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Telefono</label>
                            <input value={form.data.telefono || ''} onChange={(event) => form.setData('telefono', event.target.value)} className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" />
                        </div>

                        <div>
                            <label className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Correo</label>
                            <input value={form.data.correo || ''} onChange={(event) => form.setData('correo', event.target.value)} className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" />
                        </div>

                        <div className="md:col-span-2">
                            <label className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Contacto pagos</label>
                            <input value={form.data.contactoPagos || ''} onChange={(event) => form.setData('contactoPagos', event.target.value)} className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" />
                        </div>

                        <div className="md:col-span-2">
                            <label className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Estado</label>
                            <select value={form.data.estado} onChange={(event) => form.setData('estado', event.target.value)} className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100">
                                <option value="activo">Activo</option>
                                <option value="moroso">Moroso</option>
                                <option value="suspendido">Suspendido</option>
                                <option value="inactivo">Inactivo</option>
                            </select>
                        </div>
                    </div>

                    <div className="flex flex-wrap justify-end gap-3 pt-4">
                        <Link href="/clientes" className="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                            Cancelar
                        </Link>
                        <button type="submit" className="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white">
                            <Save className="h-4 w-4" />
                            {mode === 'edit' ? 'Guardar cambios' : 'Guardar cliente'}
                        </button>
                    </div>
                </form>
            </div>
        </>
    );
}

ClientesForm.layout = (page) => <AppLayout>{page}</AppLayout>;

export default ClientesForm;