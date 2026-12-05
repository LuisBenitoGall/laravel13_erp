import { Head, Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import PublicLayout from '@/Layouts/PublicLayout';

export default function Terms() {
    const { t } = useTranslation();

    return (
        <PublicLayout>
            <Head title={t('terminos_y_condiciones')} />
            <div className="mx-auto max-w-3xl px-5 py-14 sm:px-8 lg:py-20">
                <h1 className="text-4xl font-bold tracking-tight">{t('terminos_y_condiciones')}</h1>
                <p className="mt-5 text-lg text-slate-600">{t('terminos_cuerpo')}</p>
                <Link href="/register" className="mt-8 inline-block font-medium text-brand-ink underline">
                    {t('volver_al_registro')}
                </Link>
            </div>
        </PublicLayout>
    );
}
