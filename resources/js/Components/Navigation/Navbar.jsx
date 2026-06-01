import { Link, usePage } from '@inertiajs/react';
import { Bars3Icon, BellIcon, MoonIcon, SunIcon } from '@heroicons/react/24/outline';

export default function Navbar({ darkMode, sidebarOpen, setSidebarOpen, toggleTheme }) {
    const { auth } = usePage().props;

    return (
        <nav className="fixed left-0 right-0 top-0 z-20 border-b border-gray-200 bg-white shadow-sm lg:left-64 dark:border-gray-700 dark:bg-gray-800">
            <div className="flex items-center justify-between px-4 py-2">
                <button
                    type="button"
                    onClick={() => setSidebarOpen(!sidebarOpen)}
                    className="rounded-lg p-1.5 text-gray-600 hover:bg-gray-100 lg:hidden dark:text-gray-300 dark:hover:bg-gray-700"
                >
                    <Bars3Icon className="h-5 w-5" />
                </button>

                <div className="ml-auto flex items-center gap-3">
                    <div className="hidden items-center gap-1 rounded-lg bg-gray-100 px-2 py-1 sm:flex dark:bg-gray-700">
                        <span className="text-sm">🌤️</span>
                        <span className="text-xs font-medium text-gray-700 dark:text-gray-200">24°C</span>
                    </div>

                    <button
                        type="button"
                        className="relative rounded-lg p-1.5 text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700"
                    >
                        <BellIcon className="h-4 w-4" />
                        <span className="absolute right-1 top-1 h-1.5 w-1.5 rounded-full bg-red-500" />
                    </button>

                    <button
                        type="button"
                        onClick={toggleTheme}
                        className="rounded-lg p-1.5 text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700"
                    >
                        {darkMode ? <SunIcon className="h-4 w-4" /> : <MoonIcon className="h-4 w-4" />}
                    </button>

                    <div className="hidden border-l border-gray-200 pl-2 sm:block dark:border-gray-700">
                        <p className="text-xs font-semibold text-gray-700 dark:text-gray-200">{auth?.user?.name ?? 'Admin'}</p>
                        <p className="text-[10px] text-gray-500 capitalize dark:text-gray-400">{String(auth?.user?.role ?? 'admin').toLowerCase()}</p>
                    </div>

                    <div className="flex h-7 w-7 items-center justify-center rounded-full bg-gradient-to-r from-blue-500 to-blue-600 text-xs font-bold text-white">
                        {(auth?.user?.name ?? 'A').charAt(0)}
                    </div>

                    <Link
                        href="/logout"
                        method="post"
                        as="button"
                        className="rounded-lg border border-gray-200 px-3 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-100 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-700"
                    >
                        Salir
                    </Link>
                </div>
            </div>
        </nav>
    );
}