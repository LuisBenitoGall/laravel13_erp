import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import LanguageSwitcher from '@/Components/LanguageSwitcher';
import { Button } from '@/Components/ui/button';

type Props = {
    children: ReactNode;
    landing?: boolean;
};

export default function PublicLayout({ children, landing = false }: Props) {
    const { t } = useTranslation();
    const { branding } = usePage<{ branding: { name: string; logo_url: string } }>().props;

    return (
        <div className="flex min-h-screen flex-col bg-white font-sans text-slate-900">
            <header className="border-b border-slate-200">
                <div className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-5 py-5 sm:px-8">
                    <Link href="/">
                        <img src={branding.logo_url} alt={branding.name} className="h-7 w-auto sm:h-8" />
                    </Link>
                    {landing && (
                        <nav aria-label={t('bienvenida_navegacion')} className="order-last flex w-full flex-wrap gap-x-6 gap-y-2 text-sm font-medium text-slate-700 md:order-0 md:w-auto">
                            <a className="hover:text-brand-ink hover:underline" href="#presentacion">{t('bienvenida_que_es')}</a>
                            <a className="hover:text-brand-ink hover:underline" href="#funcionalidades">{t('bienvenida_funcionalidades')}</a>
                            <a className="hover:text-brand-ink hover:underline" href="#tarifas">{t('bienvenida_tarifas')}</a>
                        </nav>
                    )}
                    <div className="flex items-center gap-3">
                        {landing && (
                            <Button asChild variant="secondary" className="hidden md:inline-flex">
                                <Link href="/login">{t('entrar')}</Link>
                            </Button>
                        )}
                        <LanguageSwitcher />
                    </div>
                </div>
            </header>
            <main className="flex-1">{children}</main>
            <footer className="border-t border-slate-200 bg-slate-50">
                <div className="mx-auto flex max-w-7xl flex-col gap-5 px-5 py-9 sm:px-8">
                    <Link href="/" className="self-start">
                        <img src={branding.logo_url} alt={branding.name} className="h-7 w-auto" />
                    </Link>
                    <div className="flex flex-wrap gap-x-6 gap-y-2 text-sm font-medium text-slate-600">
                        <Link className="hover:text-brand-ink hover:underline" href="/legal/notice">{t('aviso_legal')}</Link>
                        <Link className="hover:text-brand-ink hover:underline" href="/legal/terms">{t('terminos_y_condiciones')}</Link>
                    </div>
                </div>
            </footer>
        </div>
    );
}
