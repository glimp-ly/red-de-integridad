import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css', 
                'resources/js/app.js',
                //ADMIN
                'resources/css/admin/style-admin-layout.css',
                'resources/js/admin/dashboard.js',
                'resources/css/admin/style-users-index.css',
                'resources/css/admin/style-users-form.css',
                'resources/css/admin/publications.css',
                'resources/css/admin/style-login.css',
                'resources/js/admin/login.js',
                'resources/css/admin/style-dashboard.css',
                //USER
                'resources/js/pages/about.js',
                'resources/js/pages/carruseles.js',
                'resources/js/pages/contact.js',
                'resources/js/pages/declaraciones.js',
                'resources/js/pages/home.js',
                'resources/js/pages/main.js',
                'resources/js/pages/observatory.js',
                'resources/js/pages/veeduria.js',
                'resources/js/pages/pastSecretarios.js',
                'resources/js/pages/publications.js',
                'resources/js/pages/actividades.js',
                'resources/js/pages/services.js',
                'resources/js/partials/header.js',

                //CSS PAGINAS
                'resources/css/pages/style-about.css',
                'resources/css/pages/style-contact.css',
                'resources/css/pages/style-declaraciones.css',
                'resources/css/pages/style-home.css',
                'resources/css/pages/style-observatory.css',
                'resources/css/pages/style-veeduria.css',
                // 'resources/css/pages/style-pastSecretarios.css',
                'resources/css/pages/style-publications.css',
                'resources/css/pages/style-actividades.css',
                'resources/css/pages/style-services.css',

                //CSS PARTIALS
                'resources/css/partials/style-carruseles.css',
                'resources/css/partials/style-header.css',
                'resources/css/partials/style-navar.css',
                'resources/css/partials/style-pastSecretarios.css',
                'resources/css/partials/style-servicesModal.css',               
                'resources/css/partials/style-footer.css',     
                'resources/css/general.css',

                    //WEBMAIL
                'resources/css/admin/style-webmail-login.css',
                'resources/css/admin/style-webmail-compose.css',
                'resources/css/admin/style-webmail-show.css',
                'resources/css/admin/style-webmail-inbox.css',

                //JS WEBMAIL
                'resources/js/admin/webmail.js',


            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
