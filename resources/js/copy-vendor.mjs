import { copyFileSync, cpSync, mkdirSync, writeFileSync } from 'node:fs';
import { compile } from 'sass';

const files = {
    'sweetalert2/dist/sweetalert2.min.js': 'sweetalert2/sweetalert2.min.js',
    'sweetalert2/dist/sweetalert2.min.css': 'sweetalert2/sweetalert2.min.css',
    'sweetalert2/LICENSE': 'sweetalert2/LICENSE',
    '@fortawesome/fontawesome-free/css/all.min.css': 'fontawesome/css/all.min.css',
    '@fortawesome/fontawesome-free/LICENSE.txt': 'fontawesome/LICENSE.txt',
    'jquery/dist/jquery.min.js': 'jquery/jquery.min.js',
    'jquery/LICENSE.txt': 'jquery/LICENSE.txt',
    'bootstrap/dist/js/bootstrap.bundle.min.js': 'bootstrap/bootstrap.bundle.min.js',
    'bootstrap/dist/js/bootstrap.bundle.min.js.map': 'bootstrap/bootstrap.bundle.min.js.map',
    'bootstrap/LICENSE': 'bootstrap/LICENSE',
    'datatables.net/js/dataTables.min.js': 'datatables/dataTables.min.js',
    'datatables.net/License.txt': 'datatables/LICENSE.txt',
    'datatables.net-dt/css/dataTables.dataTables.min.css': 'datatables/dataTables.dataTables.min.css',
    'select2/dist/js/select2.full.min.js': 'select2/select2.full.min.js',
    'select2/dist/js/i18n/es.js': 'select2/i18n/es.js',
    'select2/dist/css/select2.min.css': 'select2/select2.min.css',
    'select2/LICENSE.md': 'select2/LICENSE.md',
};

for (const [source, destination] of Object.entries(files)) {
    const target = 'public/assets/plugins/' + destination;
    mkdirSync(target.slice(0, target.lastIndexOf('/')), { recursive: true });
    copyFileSync('node_modules/' + source, target);
}

cpSync('node_modules/@fortawesome/fontawesome-free/webfonts', 'public/assets/plugins/fontawesome/webfonts', { recursive: true });

const modal = compile('resources/sass/modal.scss', {
    style: 'compressed',
    silenceDeprecations: ['import', 'global-builtin', 'color-functions', 'if-function'],
});
writeFileSync('public/assets/plugins/bootstrap/modal.min.css', modal.css);
console.log('Librerías locales listas en public/assets/plugins. Incluye estos archivos en Git.');
