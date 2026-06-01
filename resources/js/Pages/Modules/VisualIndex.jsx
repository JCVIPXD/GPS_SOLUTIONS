import { Head, Link, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowRight,
    BarChart3,
    Camera,
    CircleDashed,
    CreditCard,
    Database,
    FileCheck,
    FileText,
    FolderKanban,
    LayoutList,
    MapPin,
    Package,
    RefreshCw,
    Settings2,
    Shield,
    Truck,
    Wrench,
} from 'lucide-react';

import AppLayout from '../../Layouts/AppLayout';

const toneStyles = {
    blue: 'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300',
    emerald: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
    amber: 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
    rose: 'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
    violet: 'bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-300',
    slate: 'bg-slate-100 text-slate-700 dark:bg-slate-700/50 dark:text-slate-200',
};

const moduleDefinitions = {
    monitoreo: {
        title: 'Monitoreo GPS',
        subtitle: 'Base del modulo para seguimiento en tiempo real, lista para conectarse a telemetria real sin mostrar eventos inventados.',
        badge: 'Operacion dependiente de integracion',
        emphasis: 'Este modulo debe poblarse desde GPS, SIM y reglas de alerta reales.',
        actions: [
            { href: '/vehiculos', label: 'Administrar vehiculos', variant: 'primary' },
            { href: '/renovaciones', label: 'Ver vigencias', variant: 'secondary' },
        ],
        scope: ['Seguimiento', 'Alertas', 'Geocercas'],
        pillars: [
            { title: 'Fuente de datos', description: 'Unidades, dispositivos y conectividad deben venir desde registros reales.', icon: Database, tone: 'blue' },
            { title: 'Configuracion', description: 'Geocercas, reglas y canales de alerta se registran antes de monitorear.', icon: Settings2, tone: 'amber' },
            { title: 'Visualizacion', description: 'El mapa y la linea de eventos quedan en estado vacio hasta enlazar telemetria.', icon: MapPin, tone: 'slate' },
        ],
        fields: [
            { label: 'Unidad vinculada', helper: 'Seleccion desde vehiculos activos.' },
            { label: 'Dispositivo GPS', helper: 'IMEI, SIM y operador asociados.' },
            { label: 'Regla de alerta', helper: 'Exceso de velocidad, desconexion o geocerca.' },
            { label: 'Responsable', helper: 'Usuario o area que recibe eventos.' },
        ],
        columns: ['Unidad', 'Ultima posicion', 'Conectividad', 'Regla', 'Responsable', 'Acciones'],
        workflows: ['Vincular GPS a la unidad', 'Configurar alertas y geocercas', 'Publicar mapa y eventos en vivo'],
        related: [
            { label: 'Vehiculos', href: '/vehiculos' },
            { label: 'Renovaciones', href: '/renovaciones' },
        ],
        status: {
            title: 'Sin telemetria sincronizada',
            description: 'La pantalla queda limpia hasta conectar ubicaciones, eventos y estado de equipos desde fuentes reales.',
            tone: 'slate',
        },
    },
    'historial-tecnico': {
        title: 'Historial Tecnico',
        subtitle: 'Registro de visitas, diagnosticos y cambios de equipo con una vista limpia para datos reales.',
        badge: 'Registro operativo',
        emphasis: 'Puede avanzar con un CRUD simple de atenciones y observaciones tecnicas.',
        actions: [
            { href: '/vehiculos', label: 'Abrir expedientes', variant: 'primary' },
            { href: '/incidencias', label: 'Gestionar incidencias', variant: 'secondary' },
        ],
        scope: ['Visitas', 'Garantias', 'Repuestos'],
        pillars: [
            { title: 'Registro base', description: 'Cada atencion debe quedar asociada a una unidad y un tecnico.', icon: Wrench, tone: 'blue' },
            { title: 'Documentacion', description: 'Diagnostico, repuestos y observaciones deben quedar trazables.', icon: FileText, tone: 'amber' },
            { title: 'Consulta', description: 'El historial se muestra vacio hasta que existan intervenciones reales.', icon: LayoutList, tone: 'slate' },
        ],
        fields: [
            { label: 'Unidad', helper: 'Placa o expediente asociado.' },
            { label: 'Tipo de atencion', helper: 'Preventivo, correctivo o garantia.' },
            { label: 'Tecnico responsable', helper: 'Usuario o proveedor asignado.' },
            { label: 'Diagnostico', helper: 'Resumen breve del trabajo realizado.' },
        ],
        columns: ['Unidad', 'Tipo de atencion', 'Tecnico', 'Fecha', 'Resultado', 'Acciones'],
        workflows: ['Registrar visita o mantenimiento', 'Adjuntar observaciones y repuestos', 'Consultar historial por unidad'],
        related: [
            { label: 'Vehiculos', href: '/vehiculos' },
            { label: 'Incidencias', href: '/incidencias' },
        ],
        status: {
            title: 'Sin intervenciones registradas',
            description: 'Las filas apareceran solo cuando soporte comience a registrar visitas, cambios y garantias.',
            tone: 'slate',
        },
    },
    cobranza: {
        title: 'Cobranza',
        subtitle: 'Base administrativa para registrar compromisos, observaciones y estado de seguimiento.',
        badge: 'Comercial con logica posterior',
        emphasis: 'Puede empezar como bitacora de gestion antes de incorporar saldos y reglas de suspension.',
        actions: [
            { href: '/pagos', label: 'Ver pagos', variant: 'primary' },
            { href: '/renovaciones', label: 'Cruzar vigencias', variant: 'secondary' },
        ],
        scope: ['Seguimiento', 'Compromisos', 'Observaciones'],
        pillars: [
            { title: 'Registro de gestion', description: 'Cada contacto debe quedar asociado a cliente, unidad o periodo.', icon: CreditCard, tone: 'blue' },
            { title: 'Cruce comercial', description: 'El modulo se alimenta mejor cuando pagos y renovaciones ya son reales.', icon: RefreshCw, tone: 'amber' },
            { title: 'Estado', description: 'No se muestran montos hasta integrar la cartera y los movimientos reales.', icon: CircleDashed, tone: 'slate' },
        ],
        fields: [
            { label: 'Cliente o unidad', helper: 'Origen de la gestion comercial.' },
            { label: 'Periodo o deuda', helper: 'Dato a confirmar desde pagos reales.' },
            { label: 'Compromiso', helper: 'Fecha, canal y responsable del seguimiento.' },
            { label: 'Observacion', helper: 'Resultado del contacto o siguiente accion.' },
        ],
        columns: ['Cliente', 'Periodo', 'Estado', 'Responsable', 'Ultima gestion', 'Acciones'],
        workflows: ['Registrar seguimiento', 'Validar pago pendiente', 'Escalar o cerrar gestion'],
        related: [
            { label: 'Pagos', href: '/pagos' },
            { label: 'Renovaciones', href: '/renovaciones' },
        ],
        status: {
            title: 'Sin cartera sincronizada',
            description: 'La grilla queda en blanco hasta enlazar movimientos reales y reglas de cobranza.',
            tone: 'slate',
        },
    },
    contratos: {
        title: 'Contratos',
        subtitle: 'Modulo basico para alta, edicion y control de contratos sin depender de calculos complejos.',
        badge: 'CRUD basico',
        emphasis: 'Es uno de los mejores candidatos para continuar porque solo requiere registrar y administrar documentos.',
        actions: [
            { href: '/clientes', label: 'Ver clientes', variant: 'primary' },
            { href: '/renovaciones', label: 'Ver renovaciones', variant: 'secondary' },
        ],
        scope: ['Registro', 'Versionado', 'Vigencia'],
        pillars: [
            { title: 'Formulario base', description: 'Cliente, unidad, tipo de servicio y vigencia del documento.', icon: FileText, tone: 'blue' },
            { title: 'Gestion administrativa', description: 'Estados como borrador, vigente o anulado sin depender de automatismos.', icon: FolderKanban, tone: 'amber' },
            { title: 'Archivo', description: 'Espacio preparado para cargar PDF, observaciones y referencias internas.', icon: Database, tone: 'emerald' },
        ],
        fields: [
            { label: 'Codigo del contrato', helper: 'Correlativo interno o externo.' },
            { label: 'Cliente', helper: 'Empresa o titular del servicio.' },
            { label: 'Unidad o servicio', helper: 'Alcance del contrato.' },
            { label: 'Fecha de inicio y fin', helper: 'Vigencia documental.' },
        ],
        columns: ['Codigo', 'Cliente', 'Servicio', 'Vigencia', 'Estado', 'Acciones'],
        workflows: ['Crear contrato', 'Editar version o anexo', 'Cambiar estado y archivar documento'],
        related: [
            { label: 'Clientes', href: '/clientes' },
            { label: 'Renovaciones', href: '/renovaciones' },
        ],
        status: {
            title: 'Sin contratos cargados',
            description: 'La administracion del modulo puede empezar apenas exista la tabla y el formulario base.',
            tone: 'emerald',
        },
    },
    certificados: {
        title: 'Certificados',
        subtitle: 'Modulo simple para emitir, registrar y consultar certificados.',
        badge: 'CRUD basico',
        emphasis: 'Puede quedar operativo con campos de emision, archivo y estado.',
        actions: [
            { href: '/vehiculos', label: 'Ver unidades', variant: 'primary' },
            { href: '/contratos', label: 'Cruzar contratos', variant: 'secondary' },
        ],
        scope: ['Emision', 'Archivo', 'Consulta'],
        pillars: [
            { title: 'Registro documental', description: 'Numero, tipo y fecha de emision del certificado.', icon: FileCheck, tone: 'blue' },
            { title: 'Relacion contractual', description: 'Se puede asociar a un contrato o renovacion existente.', icon: RefreshCw, tone: 'amber' },
            { title: 'Descarga y archivo', description: 'Espacio para PDF y evidencia de entrega.', icon: Database, tone: 'emerald' },
        ],
        fields: [
            { label: 'Codigo del certificado', helper: 'Numeracion interna o correlativa.' },
            { label: 'Unidad o contrato', helper: 'Documento al que hace referencia.' },
            { label: 'Fecha de emision', helper: 'Dia de generacion o entrega.' },
            { label: 'Archivo adjunto', helper: 'PDF o constancia relacionada.' },
        ],
        columns: ['Codigo', 'Referencia', 'Tipo', 'Emision', 'Estado', 'Acciones'],
        workflows: ['Registrar certificado', 'Adjuntar archivo', 'Consultar historico documental'],
        related: [
            { label: 'Contratos', href: '/contratos' },
            { label: 'Vehiculos', href: '/vehiculos' },
        ],
        status: {
            title: 'Sin certificados emitidos',
            description: 'El modulo queda listo para empezar con altas y consultas sin depender de automatizaciones.',
            tone: 'emerald',
        },
    },
    camaras: {
        title: 'Videovigilancia',
        subtitle: 'Catalogo y configuracion base para MDVR, camaras y almacenamiento, sin inventar parque instalado.',
        badge: 'Catalogo tecnico',
        emphasis: 'Puede iniciar como administracion de equipos, planes y configuraciones por unidad.',
        actions: [
            { href: '/vehiculos', label: 'Ver flota', variant: 'primary' },
            { href: '/inventario', label: 'Ver inventario', variant: 'secondary' },
        ],
        scope: ['Equipos', 'Configuracion', 'Archivo'],
        pillars: [
            { title: 'Equipo por unidad', description: 'Modelo MDVR, canales y almacenamiento asignados.', icon: Camera, tone: 'blue' },
            { title: 'Configuracion', description: 'SIM, operador y parametros de grabacion por vehiculo.', icon: Settings2, tone: 'amber' },
            { title: 'Cruce tecnico', description: 'Se apoya en inventario, vehiculos y soporte.', icon: Truck, tone: 'slate' },
        ],
        fields: [
            { label: 'Unidad', helper: 'Vehiculo asociado al sistema de video.' },
            { label: 'Modelo MDVR', helper: 'Equipo principal de grabacion.' },
            { label: 'Cantidad de camaras', helper: 'Canales o posiciones instaladas.' },
            { label: 'Almacenamiento', helper: 'Tipo y capacidad del medio.' },
        ],
        columns: ['Unidad', 'Modelo', 'Canales', 'Almacenamiento', 'Estado', 'Acciones'],
        workflows: ['Registrar configuracion de video', 'Asignar equipo a la unidad', 'Consultar equipamiento instalado'],
        related: [
            { label: 'Vehiculos', href: '/vehiculos' },
            { label: 'Inventario', href: '/inventario' },
        ],
        status: {
            title: 'Sin configuraciones registradas',
            description: 'La pantalla no muestra unidades ni costos hasta que exista configuracion real por vehiculo.',
            tone: 'slate',
        },
    },
    incidencias: {
        title: 'Incidencias',
        subtitle: 'Registro y seguimiento de tickets con estados vacios hasta contar con informacion real.',
        badge: 'Registro operativo',
        emphasis: 'Puede comenzar con formulario, responsables y estado de cierre.',
        actions: [
            { href: '/historial-tecnico', label: 'Ver historial tecnico', variant: 'primary' },
            { href: '/vehiculos', label: 'Abrir expediente', variant: 'secondary' },
        ],
        scope: ['Tickets', 'Seguimiento', 'Cierre'],
        pillars: [
            { title: 'Creacion del ticket', description: 'Unidad, tipo de falla y canal de reporte.', icon: AlertTriangle, tone: 'blue' },
            { title: 'Seguimiento', description: 'Responsable, prioridad y comentarios internos.', icon: FolderKanban, tone: 'amber' },
            { title: 'Resolucion', description: 'Cierre con evidencia o derivacion a historial tecnico.', icon: FileCheck, tone: 'emerald' },
        ],
        fields: [
            { label: 'Unidad o cliente', helper: 'Origen del reporte.' },
            { label: 'Descripcion', helper: 'Resumen claro del problema.' },
            { label: 'Prioridad', helper: 'Baja, media o alta.' },
            { label: 'Responsable', helper: 'Tecnico o area asignada.' },
        ],
        columns: ['Ticket', 'Unidad', 'Prioridad', 'Responsable', 'Estado', 'Acciones'],
        workflows: ['Registrar incidencia', 'Asignar responsable', 'Cerrar o derivar a historial tecnico'],
        related: [
            { label: 'Historial tecnico', href: '/historial-tecnico' },
            { label: 'Vehiculos', href: '/vehiculos' },
        ],
        status: {
            title: 'Sin tickets registrados',
            description: 'El listado se alimentara solo con incidencias creadas por soporte o atencion al cliente.',
            tone: 'slate',
        },
    },
    mantenimientos: {
        title: 'Mantenimientos',
        subtitle: 'Agenda base para programar mantenimientos y ordenar visitas tecnicas.',
        badge: 'Planificacion operativa',
        emphasis: 'Puede iniciarse como agenda CRUD antes de automatizar recordatorios o rutas.',
        actions: [
            { href: '/vehiculos', label: 'Ver unidades', variant: 'primary' },
            { href: '/historial-tecnico', label: 'Ver historial', variant: 'secondary' },
        ],
        scope: ['Agenda', 'Asignacion', 'Resultado'],
        pillars: [
            { title: 'Programacion', description: 'Crear ordenes preventivas o correctivas por unidad.', icon: Wrench, tone: 'blue' },
            { title: 'Asignacion', description: 'Definir tecnico, fecha y ubicacion de la visita.', icon: FolderKanban, tone: 'amber' },
            { title: 'Resultado', description: 'Cerrar la orden y moverla al historial tecnico.', icon: FileCheck, tone: 'emerald' },
        ],
        fields: [
            { label: 'Unidad', helper: 'Vehiculo o equipo a intervenir.' },
            { label: 'Tipo de mantenimiento', helper: 'Preventivo o correctivo.' },
            { label: 'Fecha programada', helper: 'Dia y hora comprometidos.' },
            { label: 'Responsable', helper: 'Tecnico o cuadrilla asignada.' },
        ],
        columns: ['Orden', 'Unidad', 'Tipo', 'Fecha', 'Estado', 'Acciones'],
        workflows: ['Crear orden de mantenimiento', 'Asignar tecnico y fecha', 'Cerrar con observacion final'],
        related: [
            { label: 'Historial tecnico', href: '/historial-tecnico' },
            { label: 'Vehiculos', href: '/vehiculos' },
        ],
        status: {
            title: 'Sin ordenes programadas',
            description: 'La agenda se poblara cuando se registren mantenimientos preventivos o correctivos reales.',
            tone: 'slate',
        },
    },
    inventario: {
        title: 'Inventario',
        subtitle: 'Modulo basico para altas, bajas y catalogo de equipos.',
        badge: 'CRUD basico',
        emphasis: 'Es una buena siguiente etapa porque solo necesita catalogar y administrar items.',
        actions: [
            { href: '/vehiculos', label: 'Cruzar instalaciones', variant: 'primary' },
            { href: '/camaras', label: 'Ver videovigilancia', variant: 'secondary' },
        ],
        scope: ['Catalogo', 'Stock', 'Asignaciones'],
        pillars: [
            { title: 'Alta de item', description: 'Registrar tipo, marca, serie y estado del equipo.', icon: Package, tone: 'blue' },
            { title: 'Movimiento', description: 'Entrada, salida, reserva o asignacion a una unidad.', icon: RefreshCw, tone: 'amber' },
            { title: 'Consulta', description: 'Listado limpio para administrar stock real y trazabilidad.', icon: LayoutList, tone: 'emerald' },
        ],
        fields: [
            { label: 'Codigo o serie', helper: 'Identificador unico del item.' },
            { label: 'Categoria', helper: 'GPS, camara, SIM, MDVR o accesorio.' },
            { label: 'Estado', helper: 'Disponible, asignado, reparacion o baja.' },
            { label: 'Ubicacion', helper: 'Almacen, taller o vehiculo asociado.' },
        ],
        columns: ['Codigo', 'Categoria', 'Descripcion', 'Estado', 'Ubicacion', 'Acciones'],
        workflows: ['Registrar item', 'Mover o asignar stock', 'Consultar historico de movimientos'],
        related: [
            { label: 'Vehiculos', href: '/vehiculos' },
            { label: 'Videovigilancia', href: '/camaras' },
        ],
        status: {
            title: 'Sin stock cargado',
            description: 'El modulo puede arrancar apenas exista el formulario de alta y la tabla de movimientos.',
            tone: 'emerald',
        },
    },
    auditoria: {
        title: 'Auditoria',
        subtitle: 'Consulta administrativa para eventos del sistema y trazabilidad interna.',
        badge: 'Consulta administrativa',
        emphasis: 'Puede comenzar con una tabla de eventos y filtros simples por modulo, fecha y usuario.',
        actions: [
            { href: '/reportes', label: 'Ver reportes', variant: 'primary' },
            { href: '/dashboard', label: 'Volver al panel', variant: 'secondary' },
        ],
        scope: ['Usuarios', 'Eventos', 'Filtros'],
        pillars: [
            { title: 'Origen', description: 'Eventos de login, cambios de estado y acciones sensibles.', icon: Shield, tone: 'blue' },
            { title: 'Consulta', description: 'Filtros por fecha, modulo, usuario o criticidad.', icon: LayoutList, tone: 'amber' },
            { title: 'Respaldo', description: 'Base para reportes y seguimiento administrativo.', icon: Database, tone: 'emerald' },
        ],
        fields: [
            { label: 'Usuario', helper: 'Responsable del evento.' },
            { label: 'Modulo', helper: 'Origen funcional del cambio.' },
            { label: 'Accion', helper: 'Alta, edicion, eliminacion o consulta sensible.' },
            { label: 'Fecha y observacion', helper: 'Momento y detalle del evento.' },
        ],
        columns: ['Fecha', 'Usuario', 'Modulo', 'Accion', 'Criticidad', 'Acciones'],
        workflows: ['Capturar evento', 'Filtrar por modulo', 'Exportar trazabilidad cuando sea necesario'],
        related: [
            { label: 'Reportes', href: '/reportes' },
            { label: 'Dashboard', href: '/dashboard' },
        ],
        status: {
            title: 'Sin eventos cargados',
            description: 'La auditoria debe poblarse desde acciones reales del sistema, no desde ejemplos manuales.',
            tone: 'slate',
        },
    },
    reportes: {
        title: 'Reportes',
        subtitle: 'Configuracion de salidas y formatos para exportaciones del sistema.',
        badge: 'Configuracion administrativa',
        emphasis: 'Conviene dejarlo como modulo de definicion y exportacion antes de sumar indicadores avanzados.',
        actions: [
            { href: '/pagos', label: 'Cruzar pagos', variant: 'primary' },
            { href: '/auditoria', label: 'Ver auditoria', variant: 'secondary' },
        ],
        scope: ['Definicion', 'Formato', 'Exportacion'],
        pillars: [
            { title: 'Catalogo de salidas', description: 'Definir nombre, modulo origen y criterios de filtrado.', icon: BarChart3, tone: 'blue' },
            { title: 'Formato', description: 'Excel, PDF, CSV o exportacion interna segun el caso.', icon: FileText, tone: 'amber' },
            { title: 'Ejecucion', description: 'Exportar solo cuando los datos del modulo ya sean reales.', icon: Database, tone: 'emerald' },
        ],
        fields: [
            { label: 'Nombre del reporte', helper: 'Etiqueta visible para el usuario.' },
            { label: 'Modulo origen', helper: 'Clientes, pagos, renovaciones u otro modulo.' },
            { label: 'Formato', helper: 'Excel, PDF, CSV u otro formato habilitado.' },
            { label: 'Filtro base', helper: 'Criterios por fecha, estado o responsable.' },
        ],
        columns: ['Reporte', 'Modulo', 'Formato', 'Filtro', 'Estado', 'Acciones'],
        workflows: ['Definir salida', 'Configurar formato', 'Ejecutar exportacion sobre datos reales'],
        related: [
            { label: 'Pagos', href: '/pagos' },
            { label: 'Auditoria', href: '/auditoria' },
        ],
        status: {
            title: 'Sin reportes definidos',
            description: 'El modulo queda listo para parametrizar salidas sin recurrir a indicadores fabricados.',
            tone: 'slate',
        },
    },
};

function actionClass(variant) {
    if (variant === 'primary') {
        return 'bg-blue-600 text-white hover:bg-blue-700';
    }

    return 'border border-gray-200 text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800';
}

function VisualIndex() {
    const page = usePage();
    const pathname = page.url.split('?')[0].replace(/^\//, '');
    const moduleData = moduleDefinitions[pathname] ?? moduleDefinitions.monitoreo;

    return (
        <>
            <Head title={moduleData.title} />

            <div className="space-y-6">
                <section className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div>
                        <div className="flex flex-wrap items-center gap-3">
                            <h1 className="text-2xl font-bold text-gray-900 dark:text-white">{moduleData.title}</h1>
                            <span className="rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700 dark:bg-blue-500/15 dark:text-blue-300">
                                {moduleData.badge}
                            </span>
                        </div>
                        <p className="mt-2 max-w-3xl text-sm text-gray-500 dark:text-gray-400">{moduleData.subtitle}</p>
                        <p className="mt-3 text-sm text-gray-700 dark:text-gray-200">{moduleData.emphasis}</p>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        {moduleData.actions.map((action) => (
                            <Link
                                key={`${moduleData.title}-${action.label}`}
                                href={action.href}
                                className={['inline-flex items-center rounded-lg px-4 py-2 text-sm font-medium transition', actionClass(action.variant)].join(' ')}
                            >
                                {action.label}
                            </Link>
                        ))}
                    </div>
                </section>

                <section className="flex flex-wrap gap-2">
                    {moduleData.scope.map((item) => (
                        <span key={`${moduleData.title}-${item}`} className="rounded-full border border-gray-200 bg-white px-3 py-1 text-xs font-medium text-gray-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                            {item}
                        </span>
                    ))}
                </section>

                <section className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    {moduleData.pillars.map((pillar) => (
                        <article key={`${moduleData.title}-${pillar.title}`} className="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                            <div className="flex items-start justify-between gap-4">
                                <div>
                                    <p className="text-base font-semibold text-gray-900 dark:text-white">{pillar.title}</p>
                                    <p className="mt-2 text-sm text-gray-600 dark:text-gray-300">{pillar.description}</p>
                                </div>
                                <div className={['rounded-xl p-3', toneStyles[pillar.tone] ?? toneStyles.slate].join(' ')}>
                                    <pillar.icon className="h-5 w-5" />
                                </div>
                            </div>
                        </article>
                    ))}
                </section>

                <section className="grid gap-6 xl:grid-cols-[1.35fr_0.65fr]">
                    <div className="space-y-6">
                        <article className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                            <div className="flex items-center justify-between gap-4">
                                <div>
                                    <h2 className="font-semibold text-gray-900 dark:text-white">Campos base de registro</h2>
                                    <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">Estructura sugerida para empezar el modulo con datos reales y estados vacios.</p>
                                </div>
                                <div className="rounded-xl bg-blue-100 p-3 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300">
                                    <FolderKanban className="h-5 w-5" />
                                </div>
                            </div>

                            <div className="mt-4 space-y-3">
                                {moduleData.fields.map((field) => (
                                    <div key={`${moduleData.title}-${field.label}`} className="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800/60">
                                        <p className="text-sm font-semibold text-gray-900 dark:text-white">{field.label}</p>
                                        <p className="mt-1 text-sm text-gray-600 dark:text-gray-300">{field.helper}</p>
                                    </div>
                                ))}
                            </div>
                        </article>

                        <article className="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
                            <div className="border-b border-gray-200 px-5 py-4 dark:border-gray-700">
                                <h2 className="font-semibold text-gray-900 dark:text-white">Estructura de administracion</h2>
                                <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">La tabla se mantiene vacia hasta conectar registros reales del modulo.</p>
                            </div>

                            <div className="overflow-x-auto">
                                <table className="min-w-full text-sm">
                                    <thead className="bg-gray-50 dark:bg-gray-800/70">
                                        <tr>
                                            {moduleData.columns.map((column) => (
                                                <th key={`${moduleData.title}-${column}`} className="px-5 py-3 text-left text-xs font-semibold uppercase tracking-[0.18em] text-gray-500 dark:text-gray-400">
                                                    {column}
                                                </th>
                                            ))}
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td colSpan={moduleData.columns.length} className="px-5 py-10 text-center">
                                                <CircleDashed className="mx-auto h-7 w-7 text-gray-300 dark:text-gray-600" />
                                                <p className="mt-3 text-sm font-medium text-gray-900 dark:text-white">{moduleData.status.title}</p>
                                                <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">{moduleData.status.description}</p>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </article>
                    </div>

                    <div className="space-y-6">
                        <article className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                            <h2 className="font-semibold text-gray-900 dark:text-white">Flujo minimo del modulo</h2>
                            <div className="mt-4 space-y-3">
                                {moduleData.workflows.map((step) => (
                                    <div key={`${moduleData.title}-${step}`} className="rounded-xl border border-blue-200 bg-blue-50 p-4 dark:border-blue-900/60 dark:bg-blue-950/20">
                                        <div className="flex items-start gap-3">
                                            <span className="mt-1 h-2 w-2 rounded-full bg-blue-500" />
                                            <p className="text-sm text-gray-700 dark:text-gray-200">{step}</p>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </article>

                        <article className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                            <h2 className="font-semibold text-gray-900 dark:text-white">Dependencias y accesos</h2>
                            <p className="mt-2 text-sm text-gray-500 dark:text-gray-400">Enlaces relacionados para registrar informacion primero y luego ampliar la logica del modulo.</p>

                            <div className="mt-4 rounded-2xl border border-dashed border-gray-300 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800/60">
                                <div className="space-y-3">
                                    {moduleData.related.map((item) => (
                                        <Link
                                            key={`${moduleData.title}-${item.label}`}
                                            href={item.href}
                                            className="flex items-center justify-between rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm font-medium text-gray-700 transition hover:border-blue-300 hover:text-blue-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:border-blue-700 dark:hover:text-blue-300"
                                        >
                                            <span>{item.label}</span>
                                            <ArrowRight className="h-4 w-4" />
                                        </Link>
                                    ))}
                                </div>
                            </div>

                            <div className={['mt-4 rounded-xl border p-4', moduleData.status.tone === 'emerald' ? 'border-emerald-200 bg-emerald-50 dark:border-emerald-900/60 dark:bg-emerald-950/20' : moduleData.status.tone === 'amber' ? 'border-amber-200 bg-amber-50 dark:border-amber-900/60 dark:bg-amber-950/20' : 'border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800/70'].join(' ')}>
                                <p className="font-semibold text-gray-900 dark:text-white">Estado actual</p>
                                <p className="mt-1 text-sm text-gray-600 dark:text-gray-300">{moduleData.status.description}</p>
                            </div>
                        </article>
                    </div>
                </section>
            </div>
        </>
    );
}

VisualIndex.layout = (page) => <AppLayout>{page}</AppLayout>;

export default VisualIndex;