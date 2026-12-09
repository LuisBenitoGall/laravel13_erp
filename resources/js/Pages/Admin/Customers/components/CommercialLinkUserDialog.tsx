import { useForm } from '@inertiajs/react';
import { type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';

import { Field, FormHelpScope, Input } from '@/Components/Form';
import { Button } from '@/Components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/Components/ui/dialog';
import type { CommercialLinkUserRow } from '@/types/admin';

type ContactFormData = {
    name: string;
    surname: string;
    email: string;
    position: string;
};

type Props = {
    /** `/admin/companies/customers/{id}/users` o `/admin/companies/providers/{id}/users`. */
    baseUrl: string;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** null = alta; fila = edición (email solo lectura). */
    contact: CommercialLinkUserRow | null;
    onSaved: () => void;
};

/** Alta / edición mínima de un contacto de la contraparte tutelada (sin rol ni credenciales). */
export default function CommercialLinkUserDialog({
    baseUrl,
    open,
    onOpenChange,
    contact,
    onSaved,
}: Props) {
    const { t } = useTranslation();
    const isEdit = contact !== null;

    const form = useForm<ContactFormData>({
        name: contact?.name ?? '',
        surname: contact?.surname ?? '',
        email: contact?.email ?? '',
        position: contact?.position ?? '',
    });

    const onSubmit = (event: FormEvent) => {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                onOpenChange(false);
                onSaved();
            },
        };

        if (isEdit) {
            form.transform((data) => ({
                name: data.name,
                surname: data.surname || null,
                position: data.position || null,
            }));
            form.put(`${baseUrl}/${contact.id}`, options);
        } else {
            form.transform((data) => ({
                name: data.name,
                surname: data.surname || null,
                email: data.email,
                position: data.position || null,
            }));
            form.post(baseUrl, options);
        }
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>{t(isEdit ? 'editar_usuario' : 'usuario_nuevo')}</DialogTitle>
                </DialogHeader>
                <FormHelpScope value="commercial_link_users">
                    <form
                        onSubmit={onSubmit}
                        className="space-y-4"
                        data-mode={isEdit ? 'edit' : 'create'}
                    >
                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <Field
                                label={t('nombre')}
                                htmlFor="commercial-link-user-name"
                                fieldKey="name"
                                error={form.errors.name}
                                required
                            >
                                <Input
                                    id="commercial-link-user-name"
                                    value={form.data.name}
                                    autoComplete="off"
                                    disabled={form.processing}
                                    onChange={(e) => form.setData('name', e.target.value)}
                                />
                            </Field>
                            <Field
                                label={t('apellidos')}
                                htmlFor="commercial-link-user-surname"
                                fieldKey="surname"
                                error={form.errors.surname}
                            >
                                <Input
                                    id="commercial-link-user-surname"
                                    value={form.data.surname}
                                    autoComplete="off"
                                    disabled={form.processing}
                                    onChange={(e) => form.setData('surname', e.target.value)}
                                />
                            </Field>
                        </div>

                        <Field
                            label={t('email')}
                            htmlFor="commercial-link-user-email"
                            fieldKey="email"
                            error={form.errors.email}
                            required={!isEdit}
                        >
                            <Input
                                id="commercial-link-user-email"
                                type="email"
                                value={form.data.email}
                                autoComplete="off"
                                readOnly={isEdit}
                                disabled={isEdit || form.processing}
                                onChange={(e) => form.setData('email', e.target.value)}
                            />
                        </Field>

                        <Field
                            label={t('cargo')}
                            htmlFor="commercial-link-user-position"
                            fieldKey="position"
                            error={form.errors.position}
                        >
                            <Input
                                id="commercial-link-user-position"
                                value={form.data.position}
                                autoComplete="off"
                                disabled={form.processing}
                                onChange={(e) => form.setData('position', e.target.value)}
                            />
                        </Field>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="secondary"
                                onClick={() => onOpenChange(false)}
                            >
                                {t('cancelar')}
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {t('guardar')}
                            </Button>
                        </DialogFooter>
                    </form>
                </FormHelpScope>
            </DialogContent>
        </Dialog>
    );
}
