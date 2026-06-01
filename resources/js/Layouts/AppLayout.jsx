import { useEffect, useState } from 'react';
import Navbar from '../Components/Navigation/Navbar';
import Sidebar from '../Components/Navigation/Sidebar';

function resolveInitialTheme() {
    if (typeof window === 'undefined') {
        return false;
    }

    const savedTheme = window.localStorage.getItem('theme');

    if (savedTheme) {
        return savedTheme === 'dark';
    }

    return window.matchMedia('(prefers-color-scheme: dark)').matches;
}

export default function AppLayout({ children }) {
    const [sidebarOpen, setSidebarOpen] = useState(false);
    const [darkMode, setDarkMode] = useState(resolveInitialTheme);

    useEffect(() => {
        document.documentElement.classList.toggle('dark', darkMode);
        document.documentElement.style.colorScheme = darkMode ? 'dark' : 'light';
        window.localStorage.setItem('theme', darkMode ? 'dark' : 'light');
    }, [darkMode]);

    const toggleTheme = () => {
        setDarkMode((current) => !current);
    };

    return (
        <div className="min-h-screen bg-gray-50 text-slate-900 dark:bg-gray-900 dark:text-slate-100">
            <aside className="fixed inset-y-0 left-0 z-30 hidden w-64 lg:block">
                <Sidebar darkMode={darkMode} />
            </aside>

            <div className="lg:ml-64">
                <Navbar
                    darkMode={darkMode}
                    setSidebarOpen={setSidebarOpen}
                    sidebarOpen={sidebarOpen}
                    toggleTheme={toggleTheme}
                />
                <main className="p-5 pt-16">{children}</main>
            </div>

            {sidebarOpen && (
                <div className="fixed inset-0 z-40 lg:hidden">
                    <button
                        type="button"
                        aria-label="Cerrar menu lateral"
                        className="absolute inset-0 bg-slate-950/60"
                        onClick={() => setSidebarOpen(false)}
                    />
                    <aside className="relative z-10 h-full w-64 shadow-2xl">
                        <Sidebar darkMode={darkMode} />
                    </aside>
                </div>
            )}
        </div>
    );
}