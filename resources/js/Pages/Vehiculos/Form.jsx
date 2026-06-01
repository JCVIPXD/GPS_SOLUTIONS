import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Save } from 'lucide-react';
import { useMemo, useState } from 'react';

import AppLayout from '../../Layouts/AppLayout';

const tipoVigenciaOptions = [
    { value: 'mensual', label: 'Mensual', meses: 1 },
    { value: 'trimestral', label: 'Trimestral', meses: 3 },
    { value: 'semestral', label: 'Semestral', meses: 6 },
    { value: 'anual', label: 'Anual', meses: 12 },
];

const emptyVehiculo = {
    clienteId: 1,
    placa: '',
    marca: '',
    modelo: '',
    ano: '',
    color: '',
    vin: '',
    motor: '',
    imei: '',
    simCard: '',
    operador: 'CLARO',
    tecnologia: '4G',
    fechaInstalacion: '',
    tipoVigencia: 'anual',
    periodoMeses: 12,
    fechaVencimiento: '',
    precioInstalacion: '',
    precioRenovacion: '',
    descuento: '',
    cortesiaComercial: false,
    observacionesComerciales: '',
    tieneVideovigilancia: false,
    modeloMdvr: '',
    cantidadCamaras: '',
    tipoAlmacenamiento: 'SSD',
    capacidadDisco: '',
    simCardVideo: '',
    operadorVideo: 'CLARO',
    costoVideoMensual: '',
};

function VehiculosForm({ mode, vehiculo, clientes = [] }) {
    const [formData, setFormData] = useState(() => ({
        ...emptyVehiculo,
        ...vehiculo,
        clienteId: vehiculo?.clienteId ?? 1,
        tipoVigencia: vehiculo?.tipoVigencia ?? 'anual',
        periodoMeses: vehiculo?.periodoMeses ?? 12,
    }));
    const [submitted, setSubmitted] = useState(false);

    const periodoActual = useMemo(
        () => tipoVigenciaOptions.find((item) => item.value === formData.tipoVigencia)?.meses ?? 12,
        [formData.tipoVigencia],
    );

    const handleChange = (field, value) => {
        setFormData((current) => ({ ...current, [field]: value }));
        setSubmitted(false);
    };

    const handleSubmit = (event) => {
        event.preventDefault();
        setSubmitted(true);
    };

    return (
        <>
            <Head title={mode === 'edit' ? 'Editar vehiculo' : 'Nuevo vehiculo'} />

            <div className="mx-auto max-w-5xl space-y-6">
                <section className="flex items-start gap-4">
                    <Link href={mode === 'edit' && vehiculo ? `/vehiculos/expediente/${vehiculo.id}` : '/vehiculos'} className="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-gray-200 text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                        <ArrowLeft className="h-5 w-5" />
                    </Link>
                    <div>
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">{mode === 'edit' ? 'Editar vehiculo' : 'Nuevo vehiculo'}</h1>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">Formulario alineado al expediente vehicular, vigencia y videovigilancia del frontend original.</p>
                    </div>
                </section>

                <form onSubmit={handleSubmit} className="space-y-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <section className="space-y-4">
                        <div className="flex items-center justify-between border-b border-gray-200 pb-3 dark:border-gray-700">
                            <h2 className="font-semibold text-gray-900 dark:text-white">Datos generales de la unidad</h2>
                            <span className="text-xs text-gray-500 dark:text-gray-400">Cliente, identificacion y datos vehiculares</span>
                        </div>
                        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                            <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Placa</span><input value={formData.placa} onChange={(event) => handleChange('placa', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" required /></label>
                            <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Cliente</span><select value={formData.clienteId} onChange={(event) => handleChange('clienteId', Number(event.target.value))} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100">{clientes.map((cliente) => <option key={cliente.id} value={cliente.id}>{cliente.razonSocial}</option>)}</select></label>
                            <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Marca</span><input value={formData.marca} onChange={(event) => handleChange('marca', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" /></label>
                            <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Modelo</span><input value={formData.modelo} onChange={(event) => handleChange('modelo', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" /></label>
                            <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Ano</span><input type="number" value={formData.ano} onChange={(event) => handleChange('ano', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" /></label>
                            <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Color</span><input value={formData.color} onChange={(event) => handleChange('color', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" /></label>
                            <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">VIN</span><input value={formData.vin} onChange={(event) => handleChange('vin', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" /></label>
                            <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Motor</span><input value={formData.motor} onChange={(event) => handleChange('motor', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" /></label>
                        </div>
                    </section>

                    <section className="space-y-4">
                        <div className="flex items-center justify-between border-b border-gray-200 pb-3 dark:border-gray-700">
                            <h2 className="font-semibold text-gray-900 dark:text-white">Datos GPS y conectividad</h2>
                            <span className="text-xs text-gray-500 dark:text-gray-400">IMEI, SIM, operador y tecnologia</span>
                        </div>
                        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                            <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">IMEI GPS</span><input value={formData.imei} onChange={(event) => handleChange('imei', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" /></label>
                            <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">SIM Card</span><input value={formData.simCard} onChange={(event) => handleChange('simCard', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" /></label>
                            <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Operador</span><select value={formData.operador} onChange={(event) => handleChange('operador', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100"><option>CLARO</option><option>MOVISTAR</option><option>BITEL</option><option>ENTEL</option></select></label>
                            <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Tecnologia</span><select value={formData.tecnologia} onChange={(event) => handleChange('tecnologia', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100"><option>2G</option><option>3G</option><option>4G</option></select></label>
                        </div>
                    </section>

                    <section className="space-y-4">
                        <div className="flex items-center justify-between border-b border-gray-200 pb-3 dark:border-gray-700">
                            <h2 className="font-semibold text-gray-900 dark:text-white">Instalacion, vigencia y renovacion</h2>
                            <span className="text-xs text-gray-500 dark:text-gray-400">Campos clave para calculos automaticos y alertas</span>
                        </div>
                        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                            <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Fecha instalacion</span><input type="date" value={formData.fechaInstalacion} onChange={(event) => handleChange('fechaInstalacion', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" /></label>
                            <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Tipo vigencia</span><select value={formData.tipoVigencia} onChange={(event) => handleChange('tipoVigencia', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100">{tipoVigenciaOptions.map((option) => <option key={option.value} value={option.value}>{option.label}</option>)}</select></label>
                            <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Periodo (meses)</span><input type="number" value={formData.periodoMeses || periodoActual} onChange={(event) => handleChange('periodoMeses', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" /></label>
                            <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Fecha vencimiento</span><input type="date" value={formData.fechaVencimiento} onChange={(event) => handleChange('fechaVencimiento', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" /></label>
                            <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Precio instalacion</span><input type="number" step="0.01" value={formData.precioInstalacion || ''} onChange={(event) => handleChange('precioInstalacion', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" placeholder="250.00" /></label>
                            <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Precio renovacion</span><input type="number" step="0.01" value={formData.precioRenovacion} onChange={(event) => handleChange('precioRenovacion', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" placeholder="150.00" /></label>
                            <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Descuento</span><input type="number" step="0.01" value={formData.descuento || ''} onChange={(event) => handleChange('descuento', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" placeholder="0.00" /></label>
                            <div className="flex items-end"><label className="flex w-full items-center gap-3 rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"><input type="checkbox" checked={Boolean(formData.cortesiaComercial)} onChange={(event) => handleChange('cortesiaComercial', event.target.checked)} className="h-4 w-4" /> Cortesia comercial</label></div>
                        </div>
                        <label className="block space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Observaciones comerciales</span><textarea rows="3" value={formData.observacionesComerciales || ''} onChange={(event) => handleChange('observacionesComerciales', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" placeholder="Promociones, notas de cobranza, acuerdos especiales..." /></label>
                    </section>

                    <section className="space-y-4">
                        <div className="flex items-center justify-between border-b border-gray-200 pb-3 dark:border-gray-700">
                            <h2 className="font-semibold text-gray-900 dark:text-white">Videovigilancia vehicular</h2>
                            <label className="flex items-center gap-3 text-sm font-medium text-gray-700 dark:text-gray-200">
                                <input type="checkbox" checked={formData.tieneVideovigilancia} onChange={(event) => handleChange('tieneVideovigilancia', event.target.checked)} className="h-4 w-4" />
                                ¿Cuenta con videovigilancia?
                            </label>
                        </div>

                        {formData.tieneVideovigilancia ? (
                            <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                                <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Modelo MDVR</span><input value={formData.modeloMdvr || ''} onChange={(event) => handleChange('modeloMdvr', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" /></label>
                                <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Cantidad camaras</span><input type="number" value={formData.cantidadCamaras || ''} onChange={(event) => handleChange('cantidadCamaras', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" /></label>
                                <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Tipo almacenamiento</span><select value={formData.tipoAlmacenamiento || 'SSD'} onChange={(event) => handleChange('tipoAlmacenamiento', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100"><option>SSD</option><option>HDD</option></select></label>
                                <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Capacidad disco (GB)</span><input type="number" value={formData.capacidadDisco || ''} onChange={(event) => handleChange('capacidadDisco', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" /></label>
                                <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">SIM Card video</span><input value={formData.simCardVideo || ''} onChange={(event) => handleChange('simCardVideo', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" /></label>
                                <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Operador video</span><select value={formData.operadorVideo || 'CLARO'} onChange={(event) => handleChange('operadorVideo', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100"><option>CLARO</option><option>MOVISTAR</option><option>BITEL</option><option>ENTEL</option></select></label>
                                <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Costo adicional mensual</span><input type="number" step="0.01" value={formData.costoVideoMensual || ''} onChange={(event) => handleChange('costoVideoMensual', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" placeholder="80.00" /></label>
                            </div>
                        ) : (
                            <div className="rounded-xl border border-dashed border-gray-300 bg-gray-50 p-4 text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-800/60 dark:text-gray-300">
                                Si se activa, se habilitan modelo MDVR, camaras, almacenamiento, SIM video, operador y costo adicional mensual.
                            </div>
                        )}
                    </section>

                    {submitted && (
                        <div className="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-700 dark:border-blue-500/20 dark:bg-blue-500/10 dark:text-blue-200">
                            El formulario visual quedo alineado. El siguiente paso es conectar submit real con validaciones y persistencia en Laravel.
                        </div>
                    )}

                    <div className="flex flex-wrap justify-end gap-3 pt-2">
                        <Link href={mode === 'edit' && vehiculo ? `/vehiculos/expediente/${vehiculo.id}` : '/vehiculos'} className="rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                            Cancelar
                        </Link>
                        <button type="submit" className="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700">
                            <Save className="h-4 w-4" />
                            {mode === 'edit' ? 'Guardar vehiculo' : 'Guardar vehiculo'}
                        </button>
                    </div>
                </form>
            </div>
        </>
    );
}

VehiculosForm.layout = (page) => <AppLayout>{page}</AppLayout>;

export default VehiculosForm;