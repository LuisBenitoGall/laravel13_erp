/**
 * Runner invocado por Pest (node --experimental-strip-types).
 * Exit 0 si todos los casos pasan.
 */
import { resolvePageHelpCode } from '../../resources/js/lib/resolvePageHelpCode.ts';

type Case = {
    input: {
        optionHref?: string | null;
        suboptionKey?: string | null;
        helpCode?: string | null;
    };
    expected: string | null;
};

const cases: Case[] = [
    {
        input: { optionHref: '/admin/products/tariffs', suboptionKey: 'dashboard' },
        expected: 'tariffs.index',
    },
    {
        input: { optionHref: '/admin/products/tariffs/', suboptionKey: 'dashboard' },
        expected: 'tariffs.index',
    },
    {
        input: { optionHref: '/admin/products/tariffs', suboptionKey: 'tarifa_nueva' },
        expected: 'tariffs.create',
    },
    {
        input: { optionHref: '/admin/products/tariffs', suboptionKey: 'editar' },
        expected: 'tariffs.edit',
    },
    {
        input: {
            optionHref: '/admin/products/tariffs',
            suboptionKey: 'dashboard',
            helpCode: 'custom.override',
        },
        expected: 'custom.override',
    },
    {
        input: { optionHref: '/admin/products/tariffs', suboptionKey: 'mi_cuenta' },
        expected: null,
    },
    {
        input: { optionHref: '', suboptionKey: 'dashboard' },
        expected: null,
    },
    {
        input: { optionHref: '/admin/products/tariffs', suboptionKey: 'producto_nuevo' },
        expected: 'tariffs.create',
    },
    {
        input: { optionHref: '/admin/products/tariffs', suboptionKey: 'rol_crear' },
        expected: 'tariffs.create',
    },
    {
        input: { optionHref: '/admin/settings/contents', suboptionKey: 'contenido_editar' },
        expected: 'contents.edit',
    },
];

let failed = 0;

for (const { input, expected } of cases) {
    const got = resolvePageHelpCode(input);
    if (got !== expected) {
        console.error(JSON.stringify({ input, expected, got }));
        failed += 1;
    }
}

if (failed > 0) {
    console.error(`resolvePageHelpCode: ${failed} caso(s) fallaron`);
    process.exit(1);
}

console.log(`resolvePageHelpCode: ${cases.length} casos OK`);
