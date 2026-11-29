import defaultTheme from "tailwindcss/defaultTheme";
import forms from "@tailwindcss/forms";
import lineClamp from "@tailwindcss/line-clamp"; // Tambahkan import ini

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        "./vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php",
        "./storage/framework/views/*.php",
        "./resources/views/**/*.blade.php",
        "./resources/js/**/*.js",
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ["Geist", ...defaultTheme.fontFamily.sans],
            },
            // Warna brand (Final Guidelines hlm. 6): Navy #0A2540 (primary), Deep Teal #2A9D8F (secondary),
            // Soft Gray #F2F4F7 (accent). Skala turunan untuk tema gelap web.
            colors: {
                navy: {
                    50: "#EEF3F8", 100: "#D5E0EB", 200: "#A9BED3", 300: "#7895B2", 400: "#4A6B8C",
                    500: "#2B4A6B", 600: "#1B3958", 700: "#132E4B", 800: "#0E2945",
                    900: "#0A2540", // Navy Blue — primary
                    950: "#061827", // latar halaman (lebih gelap dari primary)
                },
                teal: {
                    50: "#E9F7F5", 100: "#C9ECE7", 200: "#97D9CF", 300: "#62C2B5", 400: "#3FB0A1",
                    500: "#2A9D8F", // Deep Teal — secondary
                    600: "#1F7D72", // tombol (teks putih lolos kontras AA)
                    700: "#1A665D", 800: "#16524B", 900: "#123F3A",
                },
                mist: "#F2F4F7", // Soft Gray — accent
            },
        },
    },

    plugins: [
        forms,
    ],
};
