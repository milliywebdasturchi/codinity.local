const defaultTheme = require('tailwindcss/defaultTheme');

/*
 * Design tokens: warm stone neutrals (slate/blue/violet/codinity all map to
 * stone), cream surface #fbf8f3, near-black primary (#1c1917), hairline
 * #e7e5e4 borders, a single rare amber accent, Inter + JetBrains Mono,
 * small radii, no gradients.
 */
module.exports = {
    content: [
        './resources/**/*.blade.php',
        './resources/**/*.js',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                mono: ['"JetBrains Mono"', ...defaultTheme.fontFamily.mono],
            },
            borderRadius: {
                // shadcn scale: --radius .625rem. Large legacy sizes are pulled in.
                xl: '0.625rem',
                '2xl': '0.75rem',
                '3xl': '0.875rem',
            },
            colors: {
                // shadcn / ReUI neutral scale (every page uses "slate").
                slate: {
                    50: '#fafaf9',
                    100: '#f5f5f4',
                    200: '#e7e5e4',
                    300: '#d6d3d1',
                    400: '#a8a29e',
                    500: '#78716c',
                    600: '#57534e',
                    700: '#44403c',
                    800: '#292524',
                    900: '#1c1917',
                    950: '#0c0a09',
                },
                // The old blue/violet accents become the neutral primary,
                // exactly how ReUI uses a monochrome interface.
                blue: {
                    50: '#fafaf9',
                    100: '#f5f5f4',
                    200: '#e7e5e4',
                    300: '#d6d3d1',
                    400: '#a8a29e',
                    500: '#1c1917',
                    600: '#1c1917',
                    700: '#1c1917',
                    800: '#0c0a09',
                    900: '#0c0a09',
                },
                violet: {
                    500: '#1c1917',
                    700: '#44403c',
                },
                codinity: {
                    blue: '#1c1917',
                    purple: '#44403c',
                    navy: '#0c0a09',
                },
                // Section surfaces: quiet, almost-neutral tints.
                pastel: {
                    sky: '#f5f5f4',
                    lilac: '#f5f5f4',
                    mint: '#f5f5f4',
                    peach: '#fbf8f3',
                    lemon: '#fbf8f3',
                    rose: '#fbf8f3',
                },
                marker: '#e7e5e4',
            },
            maxWidth: {
                page: '1600px',
            },
        },
    },
    plugins: [],
};
