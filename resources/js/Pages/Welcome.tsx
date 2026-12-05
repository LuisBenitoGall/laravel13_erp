import { Head, Link, usePage } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { Button } from '@/Components/ui/button';
import PublicLayout from '@/Layouts/PublicLayout';

const features = [
    { title: 'bienvenida_catalogo', description: 'bienvenida_catalogo_texto' },
    { title: 'bienvenida_equipo', description: 'bienvenida_equipo_texto' },
    { title: 'bienvenida_empresas', description: 'bienvenida_empresas_texto' },
];

const sampleProducts = [
    { reference: 'CAT-001', label: 'bienvenida_producto_tornillo' },
    { reference: 'CAT-002', label: 'bienvenida_producto_mortero' },
    { reference: 'CAT-003', label: 'bienvenida_producto_guante' },
];

const pricingRows = ['bienvenida_precio', 'bienvenida_periodicidad', 'bienvenida_modulos'];

export default function Welcome() {
    const { t } = useTranslation();
    const { branding } = usePage<{ branding: { name: string } }>().props;

    return (
        <PublicLayout landing>
            <Head title={branding.name}>
                <meta name="description" content={t('bienvenida_subtitulo')} />
            </Head>
            <section id="presentacion" aria-labelledby="presentacion-titulo" className="bg-brand-muted">
                <div className="mx-auto grid max-w-7xl items-center gap-10 px-5 py-12 sm:px-8 lg:grid-cols-[1.2fr_1fr] lg:gap-16 lg:py-24">
                    <div className="space-y-5">
                        <p className="font-semibold text-brand-ink">{t('bienvenida_marca', { marca: branding.name })}</p>
                        <h1 id="presentacion-titulo" className="max-w-2xl text-4xl leading-[1.08] font-bold tracking-tight sm:text-5xl xl:text-6xl">
                            {t('bienvenida_titulo')}
                        </h1>
                        <p className="max-w-xl text-lg text-slate-700 sm:text-xl">{t('bienvenida_subtitulo')}</p>
                        <div className="flex flex-wrap gap-3 pt-1">
                            <Button asChild className="h-11 bg-brand-ink px-5 hover:bg-brand-secondary">
                                <Link href="/register">{t('crear_cuenta')}</Link>
                            </Button>
                            <Button asChild variant="secondary" className="h-11 px-5 md:hidden">
                                <Link href="/login">{t('entrar')}</Link>
                            </Button>
                            <Button asChild variant="secondary" className="hidden h-11 px-5 md:inline-flex">
                                <a href="#funcionalidades">{t('bienvenida_ver_funcionalidades')}</a>
                            </Button>
                        </div>
                    </div>
                    <div className="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                        <table className="w-full text-left text-sm">
                            <caption className="pb-4 text-left">
                                <span className="flex flex-wrap items-center justify-between gap-2">
                                    <span className="text-lg font-semibold">{t('bienvenida_catalogo')}</span>
                                    <span className="rounded-full bg-brand-muted px-2.5 py-1 text-xs font-medium text-brand-ink">{t('bienvenida_ejemplo')}</span>
                                </span>
                            </caption>
                            <thead className="bg-brand-muted text-brand-ink">
                                <tr>
                                    <th scope="col" className="rounded-l-md px-2.5 py-2">{t('bienvenida_referencia')}</th>
                                    <th scope="col" className="rounded-r-md px-2.5 py-2">{t('bienvenida_producto')}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {sampleProducts.map(({ reference, label }) => (
                                    <tr key={reference}>
                                        <th scope="row" className="px-2.5 py-3 font-medium whitespace-nowrap text-slate-600">{reference}</th>
                                        <td className="px-2.5 py-3">{t(label)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
            <section id="funcionalidades" aria-labelledby="funcionalidades-titulo" className="mx-auto max-w-7xl px-5 py-14 sm:px-8 lg:py-20">
                <h2 id="funcionalidades-titulo" className="mb-7 text-3xl font-bold tracking-tight sm:text-4xl">
                    {t('bienvenida_funcionalidades_titulo', { marca: branding.name })}
                </h2>
                <div className="grid gap-4 md:grid-cols-3">
                    {features.map(({ title, description }) => (
                        <article key={title} className="rounded-xl border border-slate-200 p-6">
                            <h3 className="text-xl font-semibold">{t(title)}</h3>
                            <p className="mt-2 text-slate-600">{t(description)}</p>
                        </article>
                    ))}
                </div>
            </section>
            <section id="tarifas" aria-labelledby="tarifas-titulo" className="bg-slate-50">
                <div className="mx-auto max-w-7xl px-5 py-14 sm:px-8 lg:py-20">
                    <h2 id="tarifas-titulo" className="text-3xl font-bold tracking-tight sm:text-4xl">{t('bienvenida_tarifas')}</h2>
                    <p id="tarifas-estado" className="mt-2 text-slate-600">{t('bienvenida_tarifas_estado')}</p>
                    <div className="mt-6 max-w-3xl overflow-hidden rounded-xl border border-slate-300 bg-white">
                        <table aria-labelledby="tarifas-titulo" aria-describedby="tarifas-estado" className="w-full text-left text-sm">
                            <thead className="bg-brand-muted text-brand-ink">
                                <tr>
                                    <th scope="col" className="px-4 py-3">{t('bienvenida_concepto')}</th>
                                    <th scope="col" className="px-4 py-3">{t('bienvenida_detalle')}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-200">
                                {pricingRows.map((label) => (
                                    <tr key={label}>
                                        <th scope="row" className="px-4 py-3 font-medium">{t(label)}</th>
                                        <td className="px-4 py-3 text-slate-600">{t('bienvenida_por_confirmar')}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </PublicLayout>
    );
}
