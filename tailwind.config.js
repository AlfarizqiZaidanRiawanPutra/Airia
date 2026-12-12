import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },

            colors: {
                // Identitas Airia (tema air)
                brand: {
                    50: '#F0FDFA',
                    100: '#CCFBF1',
                    500: '#14B8A6',
                    600: '#0D9488',
                    700: '#0F766E',
                    800: '#115E59',
                    900: '#134E4A',
                },
                ink: '#1E3A8A',      // judul dan angka besar
                page: '#F0F9FF',     // latar halaman
                line: '#E2E8F0',     // garis tipis
                sun: '#FDE68A',      // aksen hangat (sorotan kecil)

                // Warna status: SAMA di marker peta, badge, dan bar level air
                status: {
                    aman:    { DEFAULT: '#16A34A', bg: '#DCFCE7', text: '#166534' },
                    waspada: { DEFAULT: '#CA8A04', bg: '#FEF9C3', text: '#854D0E' },
                    kritis:  { DEFAULT: '#DC2626', bg: '#FEE2E2', text: '#991B1B' },
                    depot:   { DEFAULT: '#2563EB', bg: '#DBEAFE', text: '#1E40AF' },
                    rentan:  { DEFAULT: '#7C3AED', bg: '#EDE9FE', text: '#5B21B6' },
                },
            },

            borderRadius: {
                card: '0.75rem', // 12 px
                btn: '0.5rem',   // 8 px
            },

            boxShadow: {
                card: '0 1px 3px rgba(15, 23, 42, 0.06), 0 4px 12px rgba(15, 23, 42, 0.05)',
            },

            spacing: {
                touch: '2.75rem', // 44 px, tinggi minimal tombol di HP
            },
        },
    },

    plugins: [forms],
};