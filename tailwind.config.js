import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',   // kelas Tailwind yang dibuat lewat JavaScript (tabel dan panel tab Peta)
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Nunito', ...defaultTheme.fontFamily.sans],
            },

            colors: {
                // Desain "soft water". Nama kelas lama dipertahankan, hanya nilainya yang berganti.
                brand: {
                    50: '#F3FAFC',
                    100: '#DDF1F8',  // Embun
                    200: '#BDE3F1',
                    300: '#8FD0EA',  // Air
                    400: '#6BBFE0',
                    500: '#4AA8CF',  // Air tua
                    600: '#2F8DB4',
                    700: '#146E93',  // Biru utama
                    800: '#105874',
                    900: '#0D4259',
                },
                ink: '#15313D',      // Tinta: judul dan angka besar
                muted: '#4F6C7A',    // Teks kedua
                page: '#EEF6F9',     // Latar halaman
                line: '#D5E7EE',     // garis tipis
                sun: '#FDE68A',      // aksen hangat (sorotan kecil)

                // Warna status: SAMA di badge, bar level air, dan komponen lain
                status: {
                    aman:    { DEFAULT: '#2F9E7B', bg: '#CDEFE2', text: '#17614A' },
                    waspada: { DEFAULT: '#CA8A04', bg: '#FEF9C3', text: '#854D0E' },
                    kritis:  { DEFAULT: '#E4683F', bg: '#FFD8C8', text: '#9B3E1B' }, // "Hampir habis" (koral)
                    depot:   { DEFAULT: '#2563EB', bg: '#DBEAFE', text: '#1E40AF' },
                    rentan:  { DEFAULT: '#7C3AED', bg: '#EDE9FE', text: '#5B21B6' },
                },
            },

            borderRadius: {
                card: '1.75rem',  // 28 px
                soft: '2rem',     // 32 px
                btn: '9999px',    // pil
            },

            boxShadow: {
                card: '0 1px 3px rgba(20, 110, 147, 0.06), 0 6px 18px rgba(20, 110, 147, 0.06)',
            },

            spacing: {
                touch: '3rem',        // 48 px, target sentuh minimal
                'touch-lg': '3.75rem', // 60 px, tombol utama
            },
        },
    },

    plugins: [forms],
};