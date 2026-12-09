import defaultTheme from 'tailwindcss/defaultTheme';
import animate from 'tailwindcss-animate';

/**
 * Design system Zeus Comandos / Shadow Sistemas.
 * Tokens da seção 4 de INSTRUCOES-DESENVOLVIMENTO-ZEUS.md.
 * Regra: nunca usar cores hexadecimais soltas nos componentes; use estes tokens.
 *
 * - brand / brand-dark / brand-soft / ink / night / mute: site público e identidade.
 * - background / primary / muted / ...: variáveis CSS usadas pelos componentes de UI do painel
 *   (resources/js/components/ui), definidas em resources/css/app.css.
 *
 * @type {import('tailwindcss').Config}
 */
export default {
    // Sem tema escuro: 'class' impede que as variantes dark: reajam ao tema do sistema.
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.{vue,js,ts}',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Lato', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                brand: {
                    DEFAULT: '#0889DC',
                    dark: '#0670B4',
                    soft: '#E6F3FC',
                },
                ink: '#222427',
                night: '#2A2C2F',
                mute: '#6B7280',

                background: 'hsl(var(--background))',
                foreground: 'hsl(var(--foreground))',
                card: {
                    DEFAULT: 'hsl(var(--card))',
                    foreground: 'hsl(var(--card-foreground))',
                },
                popover: {
                    DEFAULT: 'hsl(var(--popover))',
                    foreground: 'hsl(var(--popover-foreground))',
                },
                primary: {
                    DEFAULT: 'hsl(var(--primary))',
                    foreground: 'hsl(var(--primary-foreground))',
                },
                secondary: {
                    DEFAULT: 'hsl(var(--secondary))',
                    foreground: 'hsl(var(--secondary-foreground))',
                },
                muted: {
                    DEFAULT: 'hsl(var(--muted))',
                    foreground: 'hsl(var(--muted-foreground))',
                },
                accent: {
                    DEFAULT: 'hsl(var(--accent))',
                    foreground: 'hsl(var(--accent-foreground))',
                },
                destructive: {
                    DEFAULT: 'hsl(var(--destructive))',
                    foreground: 'hsl(var(--destructive-foreground))',
                },
                border: 'hsl(var(--border))',
                input: 'hsl(var(--input))',
                ring: 'hsl(var(--ring))',
                sidebar: {
                    DEFAULT: 'hsl(var(--sidebar-background))',
                    foreground: 'hsl(var(--sidebar-foreground))',
                    primary: 'hsl(var(--sidebar-primary))',
                    'primary-foreground': 'hsl(var(--sidebar-primary-foreground))',
                    accent: 'hsl(var(--sidebar-accent))',
                    'accent-foreground': 'hsl(var(--sidebar-accent-foreground))',
                    border: 'hsl(var(--sidebar-border))',
                    ring: 'hsl(var(--sidebar-ring))',
                },
            },
            boxShadow: {
                card: '0 8px 30px rgba(15, 40, 70, 0.10)',
                pill: '0 6px 24px rgba(0, 0, 0, 0.18)',
            },
            borderRadius: {
                lg: 'var(--radius)',
                md: 'calc(var(--radius) - 1px)',
                sm: 'calc(var(--radius) - 2px)',
            },
        },
    },
    plugins: [animate],
};
