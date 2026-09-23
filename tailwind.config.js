/** @type {import('tailwindcss').Config} */
export default {
    content: [
        "./resources/**/*.blade.php",
        "./resources/**/*.js",
        "./vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php",
    ],
    theme: {
        extend: {
            colors: {
                // Custom DTMS colors
                "dtms-bg": "#F5EEDC",
                "dtms-primary": "#27548A",
                "dtms-secondary": "#183B4E",
                "dtms-accent": "#DDA853",
                "dtms-success": "#36D399",
                "dtms-warning": "#FBBD23",
                "dtms-error": "#F87272",
                "dtms-info": "#3ABFF8",
            },
        },
    },
};
