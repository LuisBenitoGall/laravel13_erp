import * as React from 'react';

import { cn } from '@/lib/utils';

export type InputGroupProps = {
    children: React.ReactNode;
    /** Addon derecho (p. ej. símbolo de moneda). Puede ir vacío. */
    addon?: React.ReactNode;
    className?: string;
};

/**
 * Input + addon derecho con borde compartido (importes / moneda).
 */
function InputGroup({ children, addon, className }: InputGroupProps) {
    return (
        <div className={cn('flex w-full max-w-xs items-stretch', className)}>
            <div className="min-w-0 flex-1 [&_input]:rounded-r-none [&_input]:border-r-0">
                {children}
            </div>
            <span
                className="inline-flex min-w-10 shrink-0 items-center justify-center rounded-r-md border border-slate-300 border-l-0 bg-slate-50 px-2.5 text-sm text-slate-600"
                aria-hidden={addon === null || addon === undefined || addon === ''}
            >
                {addon === null || addon === undefined || addon === '' ? '\u00a0' : addon}
            </span>
        </div>
    );
}

export { InputGroup };
