/** @type {import('tailwindcss').Config} */
module.exports = {
    prefix: 'ai-',
    content: [
        './resources/js/**/*.{vue,js}',
    ],
    darkMode: 'class',
    corePlugins: {
        preflight: false,
    },
    theme: {
        extend: {},
    },
    plugins: [],
}
