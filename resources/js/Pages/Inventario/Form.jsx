import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Save } from 'lucide-react';

import AppLayout from '../../Layouts/AppLayout';

const emptyItem = {
    codigo: '',
    categoria: 'GPS',
    descripcion: '',
    numeroSerie: '',
    ubicacion: '',
    estado: 'disponible',
    observacion: '',
};

function InventarioForm({ item, mode }) {
    const form = useForm(item ?? emptyItem);
    const title = mode === 'edit' ? 'Editar item' : 'Nuevo item';

    const handleSubmit = (event) => {
        event.preventDefault();

        if (mode === 'edit') {
            form.put(`/inventario/${item.id}`);
            return;
        }

        form.post('/inventario');
    };

    return (
        <>
            <Head title={title} />

            <div className="mx-auto max-w-3xl space-y-6">
                <section className="flex items-center gap-4">
                    <Link href="/inventario" className="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-gray-200 text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                        <ArrowLeft className="h-5 w-5" />
                    </Link>
                    <div>
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">{title}</h1>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">Formulario ligero para el catalogo tecnico.</p>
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
                            <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Categoria</span>
                            <select value={form.data.categoria} onChange={(event) => form.setData('categoria', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100">
                                <option value="GPS">GPS</option>
                                <option value="Camara">Camara</option>
                                <option value="MDVR">MDVR</option>
                                <option value="SIM">SIM</option>
                                <option value="Accesorio">Accesorio</option>
                            </select>
                            {form.errors.categoria && <p className="text-sm text-rose-600 dark:text-rose-300">{form.errors.categoria}</p>}
                        </label>

                        <label className="space-y-2 md:col-span-2">
                            <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Descripcion</span>
                            <input value={form.data.descripcion} onChange={(event) => form.setData('descripcion', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" required />
                            {form.errors.descripcion && <p className="text-sm text-rose-600 dark:text-rose-300">{form.errors.descripcion}</p>}
                        </label>

                        <label className="space-y-2">
                            <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Numero de serie</span>
                            <input value={form.data.numeroSerie || ''} onChange={(event) => form.setData('numeroSerie', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" />
                            {form.errors.numeroSerie && <p className="text-sm text-rose-600 dark:text-rose-300">{form.errors.numeroSerie}</p>}
                        </label>

                        <label className="space-y-2">
                            <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Ubicacion</span>
                            <input value={form.data.ubicacion} onChange={(event) => form.setData('ubicacion', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" required />
                            {form.errors.ubicacion && <p className="text-sm text-rose-600 dark:text-rose-300">{form.errors.ubicacion}</p>}
                        </label>

                        <label className="space-y-2 md:col-span-2">
                            <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Estado</span>
                            <select value={form.data.estado} onChange={(event) => form.setData('estado', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100">
                                <option value="disponible">Disponible</option>
                                <option value="asignado">Asignado</option>
                                <option value="reservado">Reservado</option>
                                <option value="reparacion">Reparacion</option>
                                <option value="baja">Baja</option>
                            </select>
                            {form.errors.estado && <p className="text-sm text-rose-600 dark:text-rose-300">{form.errors.estado}</p>}
                        </label>

                        <label className="space-y-2 md:col-span-2">
                            <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Observacion</span>
                            <textarea rows="4" value={form.data.observacion || ''} onChange={(event) => form.setData('observacion', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" />
                            {form.errors.observacion && <p className="text-sm text-rose-600 dark:text-rose-300">{form.errors.observacion}</p>}
                        </label>
                    </div>

                    <div className="flex flex-wrap justify-end gap-3 pt-2">
                        <Link href="/inventario" className="rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                            Cancelar
                        </Link>
                        <button type="submit" disabled={form.processing} className="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-70">
                            <Save className="h-4 w-4" />
                            {form.processing ? 'Guardando...' : mode === 'edit' ? 'Guardar cambios' : 'Guardar item'}
                        </button>
                    </div>
                </form>
            </div>
        </>
    );
}

InventarioForm.layout = (page) => <AppLayout>{page}</AppLayout>;

export default InventarioForm;