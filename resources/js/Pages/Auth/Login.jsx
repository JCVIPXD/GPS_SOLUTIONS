import { Head, useForm } from '@inertiajs/react';
import { ArrowRight, Eye, EyeOff, Lock, Mail, ShieldCheck, Truck, UserCircle2 } from 'lucide-react';
import { useState } from 'react';

export default function Login() {
    const [showPassword, setShowPassword] = useState(false);
    const { data, setData, post, processing, errors } = useForm({
        email: 'admin@sistema.com',
        password: '123456',
        remember: true,
    });

    const handleSubmit = (event) => {
        event.preventDefault();
        post('/login');
    };

    return (
        <>
            <Head title="Acceso" />

            <div className="relative min-h-screen overflow-hidden bg-[#020617] text-slate-100 selection:bg-blue-500/30 selection:text-blue-100">
                <div className="login-technical-grid pointer-events-none absolute inset-0 opacity-70" />
                <div className="pointer-events-none absolute -right-24 -top-24 h-80 w-80 rounded-full bg-blue-500/10 blur-3xl" />
                <div className="pointer-events-none absolute -bottom-28 -left-24 h-[26rem] w-[26rem] rounded-full bg-cyan-400/10 blur-3xl" />

                <main className="relative z-10 mx-auto flex min-h-screen w-full max-w-[1320px] items-center justify-center px-4 py-5 sm:px-6 lg:px-8">
                    <section className="grid w-full items-start gap-6 lg:grid-cols-[minmax(0,1.08fr)_420px]">
                        <div className="relative hidden min-h-[620px] overflow-hidden rounded-[28px] border border-slate-800/80 bg-[#0b1120] shadow-[0_24px_70px_rgba(2,6,23,0.58)] lg:flex lg:flex-col lg:justify-between lg:p-9 xl:p-10">
                            <div className="absolute inset-0">
                                <div className="h-full w-full bg-[radial-gradient(circle_at_top,_rgba(37,99,235,0.32),_transparent_38%),linear-gradient(180deg,rgba(15,23,42,0.35),rgba(11,17,32,0.92))]" />
                                <div className="absolute inset-0 bg-[linear-gradient(135deg,rgba(6,182,212,0.08),transparent_42%,rgba(14,165,233,0.12))]" />
                            </div>

                            <div className="relative z-10">
                                <div className="mb-3 flex items-center gap-3">
                                    <div className="flex h-14 w-14 items-center justify-center rounded-2xl border border-blue-400/30 bg-blue-500/10 text-blue-200 shadow-[0_0_25px_rgba(59,130,246,0.2)]">
                                        <Truck className="h-7 w-7" strokeWidth={1.8} />
                                    </div>
                                    <div>
                                        <h1 className="font-display text-2xl font-bold uppercase tracking-[0.22em] text-slate-100">Control Flotas</h1>
                                        <p className="font-mono-data text-xs uppercase tracking-[0.35em] text-blue-200/70">Cobranza & GPS Solutions</p>
                                    </div>
                                </div>
                            </div>

                            <div className="relative z-10 max-w-lg space-y-5">
                                <span className="inline-flex rounded-full border border-blue-400/25 bg-blue-500/10 px-4 py-1.5 font-mono-data text-xs uppercase tracking-[0.28em] text-blue-100/80">
                                    Fleet ERP Command Center
                                </span>
                                <div className="space-y-4">
                                    <h2 className="font-display text-3xl font-bold leading-tight text-slate-50 xl:text-[2.65rem]">
                                        Inteligencia operativa para control de flotas en tiempo real.
                                    </h2>
                                    <div className="h-1 w-16 rounded-full bg-blue-400" />
                                    <p className="max-w-md text-base leading-7 text-slate-300/88">
                                        Primer corte del nuevo proyecto Laravel 13 + Inertia listo para iniciar la migracion del ERP GPS empresarial.
                                    </p>
                                </div>

                                <div className="grid gap-3 pt-2 sm:grid-cols-3">
                                    <div className="login-glass-panel rounded-2xl p-3.5">
                                        <p className="font-mono-data text-lg text-blue-100">24/7</p>
                                        <p className="mt-1 text-sm text-slate-300/80">Base visual lista para modulos operativos.</p>
                                    </div>
                                    <div className="login-glass-panel rounded-2xl p-3.5">
                                        <p className="font-mono-data text-lg text-emerald-300">PHP 8.4</p>
                                        <p className="mt-1 text-sm text-slate-300/80">Entorno preparado para Laravel 13.</p>
                                    </div>
                                    <div className="login-glass-panel rounded-2xl p-3.5">
                                        <p className="font-mono-data text-lg text-amber-300">Inertia</p>
                                        <p className="mt-1 text-sm text-slate-300/80">Puente activo entre backend y React.</p>
                                    </div>
                                </div>
                            </div>

                            <div className="relative z-10 flex items-center gap-6 pt-5">
                                <div className="flex items-center gap-3 rounded-2xl border border-slate-700/60 bg-slate-900/40 px-4 py-3">
                                    <ShieldCheck className="h-5 w-5 text-emerald-300" strokeWidth={1.8} />
                                    <div>
                                        <p className="font-mono-data text-[11px] uppercase tracking-[0.3em] text-slate-400">Security Layer</p>
                                        <p className="text-sm text-slate-200">Acceso de prueba para iniciar la migracion del sistema</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div>
                            <div className="mb-8 text-center lg:hidden">
                                <div className="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl border border-blue-400/30 bg-blue-500/10 text-blue-200 shadow-[0_0_20px_rgba(59,130,246,0.2)]">
                                    <Truck className="h-8 w-8" strokeWidth={1.8} />
                                </div>
                                <h1 className="font-display text-2xl font-bold uppercase tracking-[0.2em] text-slate-100">Control Flotas</h1>
                                <p className="font-mono-data mt-2 text-xs uppercase tracking-[0.35em] text-blue-200/70">Cobranza & GPS</p>
                            </div>

                            <div className="login-glass-panel rounded-[28px] p-5 shadow-[0_24px_70px_rgba(2,6,23,0.42)] sm:p-6 lg:p-7">
                                <header className="mb-6">
                                    <p className="font-mono-data mb-3 text-xs uppercase tracking-[0.32em] text-blue-200/70">Acceso al sistema</p>
                                    <h2 className="font-display text-3xl font-bold text-slate-50">Ingrese sus credenciales</h2>
                                    <p className="mt-2 text-base leading-6 text-slate-300/80">
                                        Esta pantalla ya corre sobre Laravel + Inertia. Desde aqui ya puedes empezar la migracion real del diseño.
                                    </p>
                                </header>

                                <form onSubmit={handleSubmit} className="space-y-5">
                                    <div className="space-y-2">
                                        <label htmlFor="email" className="font-mono-data text-xs uppercase tracking-[0.24em] text-slate-400">
                                            Usuario / Email
                                        </label>
                                        <div className="group relative rounded-2xl border border-slate-700 bg-slate-900/80 transition-all duration-200 focus-within:border-blue-500 focus-within:ring-2 focus-within:ring-blue-500/20">
                                            <Mail className="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-500 transition-colors group-focus-within:text-blue-300" strokeWidth={1.8} />
                                            <input
                                                id="email"
                                                type="email"
                                                value={data.email}
                                                onChange={(event) => setData('email', event.target.value)}
                                                className="w-full rounded-2xl border-none bg-transparent py-3.5 pl-12 pr-4 text-base text-slate-100 outline-none placeholder:text-slate-500"
                                                placeholder="usuario@empresa.com"
                                                required
                                            />
                                        </div>
                                        {errors.email && <p className="text-sm text-rose-300">{errors.email}</p>}
                                    </div>

                                    <div className="space-y-2">
                                        <div className="flex items-center justify-between gap-4">
                                            <label htmlFor="password" className="font-mono-data text-xs uppercase tracking-[0.24em] text-slate-400">
                                                Contraseña
                                            </label>
                                            <span className="text-sm text-blue-300">Acceso local habilitado</span>
                                        </div>

                                        <div className="group relative rounded-2xl border border-slate-700 bg-slate-900/80 transition-all duration-200 focus-within:border-blue-500 focus-within:ring-2 focus-within:ring-blue-500/20">
                                            <Lock className="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-500 transition-colors group-focus-within:text-blue-300" strokeWidth={1.8} />
                                            <input
                                                id="password"
                                                type={showPassword ? 'text' : 'password'}
                                                value={data.password}
                                                onChange={(event) => setData('password', event.target.value)}
                                                className="w-full rounded-2xl border-none bg-transparent py-3.5 pl-12 pr-14 text-base text-slate-100 outline-none placeholder:text-slate-500"
                                                placeholder="••••••••••••"
                                                required
                                            />
                                            <button
                                                type="button"
                                                onClick={() => setShowPassword(!showPassword)}
                                                className="absolute right-3 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full text-slate-400 transition-colors hover:text-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/30"
                                                aria-label={showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'}
                                            >
                                                {showPassword ? <EyeOff className="h-5 w-5" strokeWidth={1.8} /> : <Eye className="h-5 w-5" strokeWidth={1.8} />}
                                            </button>
                                        </div>
                                        {errors.password && <p className="text-sm text-rose-300">{errors.password}</p>}
                                    </div>

                                    <div className="space-y-3">
                                        <label className="flex cursor-pointer items-center gap-3 text-sm text-slate-300/85">
                                            <input
                                                type="checkbox"
                                                checked={data.remember}
                                                onChange={(event) => setData('remember', event.target.checked)}
                                                className="h-5 w-5 rounded border-slate-600 bg-slate-900 text-blue-500 focus:ring-blue-500"
                                            />
                                            Recordar sesion en este entorno local
                                        </label>
                                        <div className="flex items-center gap-2 text-sm text-slate-400">
                                            <UserCircle2 className="h-4 w-4" strokeWidth={1.8} />
                                            Acceso inicial para seguir migrando el ERP
                                        </div>
                                    </div>

                                    <button
                                        type="submit"
                                        disabled={processing}
                                        className="group flex w-full items-center justify-center gap-3 rounded-2xl bg-blue-600 px-5 py-4 text-base font-semibold text-white shadow-[0_15px_40px_rgba(37,99,235,0.35)] transition-all duration-200 hover:bg-blue-500 disabled:cursor-not-allowed disabled:opacity-60"
                                    >
                                        {processing ? (
                                            <>
                                                <span className="h-5 w-5 animate-spin rounded-full border-2 border-white/30 border-t-white" />
                                                <span>Ingresando...</span>
                                            </>
                                        ) : (
                                            <>
                                                <span>Iniciar sesion</span>
                                                <ArrowRight className="h-5 w-5 transition-transform duration-200 group-hover:translate-x-1" strokeWidth={2} />
                                            </>
                                        )}
                                    </button>
                                </form>
                            </div>

                            <div className="mt-5 flex flex-col gap-2 text-center sm:flex-row sm:items-center sm:justify-between sm:text-left">
                                <div className="flex items-center justify-center gap-2 sm:justify-start">
                                    <span className="h-2.5 w-2.5 rounded-full bg-emerald-400 shadow-[0_0_12px_rgba(52,211,153,0.8)]" />
                                    <span className="font-mono-data text-[11px] uppercase tracking-[0.25em] text-slate-400">Laravel 13 + Inertia + React</span>
                                </div>
                                <p className="text-xs text-slate-500">© 2026 Control Flotas & Cobranza GPS</p>
                            </div>
                        </div>
                    </section>
                </main>
            </div>
        </>
    );
}