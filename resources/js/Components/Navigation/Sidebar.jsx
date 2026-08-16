import { Link, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    BarChart3,
    Camera,
    CreditCard,
    FileCheck,
    FileText,
    LayoutDashboard,
    LogOut,
    MapPin,
    Package,
    RefreshCw,
    Settings,
    Shield,
    Truck,
    Users,
    Wrench,
} from 'lucide-react';

// Cada item declara el permiso `<modulo>.ver` que el backend exige para su ruta
// (routes/web.php). El item se oculta si el usuario no tiene ese permiso. La
// seguridad real vive en backend; esto es solo experiencia de usuario (doc §9.1).
const menuSections = [
    {
        title: 'Control Operativo',
        items: [
            { href: '/dashboard', label: 'Dashboard', icon: LayoutDashboard },
            { href: '/monitoreo', label: 'Monitoreo GPS', icon: MapPin, permission: 'monitoreo.ver' },
            { href: '/clientes', label: 'Clientes', icon: Users, permission: 'clientes.ver' },
            { href: '/vehiculos', label: 'Vehiculos GPS', icon: Truck, permission: 'vehiculos.ver' },
            { href: '/historial-tecnico', label: 'Historial Tecnico', icon: AlertTriangle, permission: 'historial-tecnico.ver' },
        ],
    },
    {
        title: 'Comercial y Finanzas',
        items: [
            { href: '/renovaciones', label: 'Renovaciones', icon: RefreshCw, permission: 'renovaciones.ver' },
            { href: '/pagos', label: 'Pagos', icon: FileCheck, permission: 'pagos.ver' },
            { href: '/cobranza', label: 'Cobranza', icon: CreditCard, permission: 'cobranza.ver' },
            { href: '/contratos', label: 'Contratos', icon: FileText, permission: 'contratos.ver' },
            { href: '/certificados', label: 'Certificados', icon: FileCheck, permission: 'certificados.ver' },
        ],
    },
    {
        title: 'Soporte e Inventario',
        items: [
            { href: '/camaras', label: 'Videovigilancia', icon: Camera, permission: 'camaras.ver' },
            { href: '/incidencias', label: 'Incidencias', icon: AlertTriangle, permission: 'incidencias.ver' },
            { href: '/mantenimientos', label: 'Mantenimientos', icon: Wrench, permission: 'mantenimientos.ver' },
            { href: '/inventario', label: 'Inventario', icon: Package, permission: 'inventario.ver' },
            { href: '/configuracion-gps', label: 'Configuración GPS', icon: Settings, permission: 'vehiculos.ver' },
        ],
    },
    {
        title: 'Gobierno y Analitica',
        items: [
            { href: '/auditoria', label: 'Auditoria', icon: Shield, permission: 'auditoria.ver' },
            { href: '/reportes', label: 'Reportes', icon: BarChart3, permission: 'reportes.ver' },
        ],
    },
];

export default function Sidebar({ darkMode = false }) {
    const { auth } = usePage().props;
    const currentUrl = usePage().url;

    const permissions = auth?.user?.permissions ?? [];
    const rol = auth?.user?.roles?.[0] ?? 'Sin rol';

    const can = (permission) => !permission || permissions.includes(permission);

    // Solo se muestran los items permitidos; las secciones vacias se ocultan.
    const visibleSections = menuSections
        .map((section) => ({
            ...section,
            items: section.items.filter((item) => can(item.permission)),
        }))
        .filter((section) => section.items.length > 0);

    return (
        <div className="flex h-full w-64 flex-col border-r border-gray-200 bg-white text-gray-900 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
            <div className="border-b border-gray-200 px-4 py-4 dark:border-gray-800">
                <h1 className="text-lg font-bold uppercase tracking-[0.2em] text-gray-900 dark:text-white">Control Flotas</h1>
                <p className="mt-1 text-[10px] tracking-[0.35em] text-blue-600 dark:text-blue-400">COBRANZA & GPS</p>
            </div>

            <div className="mx-2 mt-3 rounded-lg bg-gray-100 p-3 dark:bg-gray-800">
                <div className="flex items-center gap-2">
                    <div className="flex h-8 w-8 items-center justify-center rounded-full bg-blue-600 text-sm font-bold text-white">
                        {(auth?.user?.name ?? 'A').charAt(0)}
                    </div>
                    <div>
                        <p className="text-xs font-semibold text-gray-900 dark:text-white">{auth?.user?.name ?? 'Usuario'}</p>
                        <p className="text-[10px] text-gray-500 dark:text-gray-400">{rol}</p>
                    </div>
                </div>
            </div>

            <nav className="sidebar-scroll flex-1 space-y-4 overflow-y-auto px-2 py-3">
                {visibleSections.map((section) => (
                    <div key={section.title}>
                        <p className="px-2 text-[10px] uppercase tracking-[0.18em] text-gray-500 dark:text-gray-500">{section.title}</p>

                        <div className="mt-2 space-y-0.5">
                            {section.items.map((item) => {
                                const isActive = item.href !== '/dashboard'
                                    ? currentUrl.startsWith(item.href)
                                    : currentUrl === '/dashboard' && item.label === 'Dashboard';

                                return (
                                    <Link
                                        key={`${section.title}-${item.label}`}
                                        href={item.href}
                                        className={[
                                            'flex items-center gap-2 rounded-lg px-2 py-2 text-sm transition-all',
                                            isActive
                                                ? 'bg-blue-600 text-white shadow-sm'
                                                : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white',
                                        ].join(' ')}
                                    >
                                        <item.icon className="h-4 w-4 shrink-0" />
                                        <span className="flex-1">{item.label}</span>
                                        {item.pending && (
                                            <span className="rounded-full border border-gray-300 px-2 py-0.5 text-[9px] uppercase tracking-[0.18em] text-gray-500 dark:border-gray-700 dark:text-gray-400">
                                                Prox.
                                            </span>
                                        )}
                                    </Link>
                                );
                            })}
                        </div>
                    </div>
                ))}
            </nav>

            <div className="border-t border-gray-200 p-3 dark:border-gray-800">
                <div className="mb-3 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-[11px] text-gray-600 dark:border-gray-700 dark:bg-gray-800/80 dark:text-gray-300">
                    Tema actual: {darkMode ? 'Oscuro' : 'Claro'}
                </div>
                <button type="button" className="flex w-full items-center gap-2 rounded-lg px-2 py-1.5 text-sm text-gray-600 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800">
                    <Settings className="h-4 w-4" />
                    <span>Configuracion</span>
                </button>
                <Link href="/logout" method="post" as="button" className="mt-1 flex w-full items-center gap-2 rounded-lg px-2 py-1.5 text-sm text-red-400 hover:bg-red-900/20">
                    <LogOut className="h-4 w-4" />
                    <span>Cerrar Sesion</span>
                </Link>
                <div className="mt-3 text-center text-[9px] text-gray-400 dark:text-gray-600">
                    <p>© 2024 Control Flotas</p>
                    <p>v2.1.0</p>
                </div>
            </div>
        </div>
    );
}
