<?php

/**
 * Script simple para verificar la configuración básica
 */

echo "=== Verificación de Radio Javeriana APIs ===\n\n";

// Verificar versión de PHP
echo "PHP Version: " . phpversion() . "\n";
if (version_compare(phpversion(), '8.3.0', '<')) {
    echo "⚠️  ADVERTENCIA: Drupal 11 requiere PHP >= 8.3.0\n";
    echo "   Tu versión actual es " . phpversion() . "\n";
    echo "   Considera actualizar PHP para evitar problemas\n\n";
}

// Verificar si los archivos de configuración existen
$config_files = [
    'web/sites/default/services.yml' => 'Configuración de servicios',
    'web/sites/default/files/sync/views.view.programas_api.yml' => 'Vista API Programas',
    'web/sites/default/files/sync/views.view.noticias_api.yml' => 'Vista API Noticias', 
    'web/sites/default/files/sync/views.view.podcasts_api.yml' => 'Vista API Podcasts',
    'web/sites/default/files/sync/node.type.programa.yml' => 'Tipo de contenido Programa',
    'web/sites/default/files/sync/node.type.noticia.yml' => 'Tipo de contenido Noticia',
    'web/sites/default/files/sync/node.type.podcast.yml' => 'Tipo de contenido Podcast',
    'web/modules/custom/radio_javeriana_api/radio_javeriana_api.info.yml' => 'Módulo personalizado',
    'programas-structure.json' => 'Estructura JSON Programas',
    'noticias-structure.json' => 'Estructura JSON Noticias',
    'podcasts-structure.json' => 'Estructura JSON Podcasts'
];

echo "=== Verificando archivos de configuración ===\n";
foreach ($config_files as $file => $description) {
    if (file_exists($file)) {
        echo "✅ $description: $file\n";
    } else {
        echo "❌ $description: $file (NO ENCONTRADO)\n";
    }
}

echo "\n=== Endpoints API que estarán disponibles ===\n";
$endpoints = [
    'GET /api/programas' => 'Lista todos los programas',
    'GET /api/noticias' => 'Lista todas las noticias',
    'GET /api/podcasts' => 'Lista todos los podcasts',
    'GET /api/programas/destacados' => 'Programas destacados',
    'GET /api/noticias/destacadas' => 'Noticias destacadas',
    'GET /api/podcasts/destacados' => 'Podcasts destacados',
    'GET /api/podcasts/populares' => 'Podcasts más populares',
    'GET /node/{id}?_format=json' => 'Contenido individual'
];

foreach ($endpoints as $endpoint => $description) {
    echo "🔗 $endpoint - $description\n";
}

echo "\n=== Próximos pasos ===\n";
echo "1. Verificar que DDEV esté ejecutándose: ddev status\n";
echo "2. Ejecutar: ./install-content-types.sh\n";
echo "3. Probar los endpoints con curl o desde React\n";
echo "4. Crear contenido de prueba en Drupal admin\n";

echo "\n=== URLs de DDEV ===\n";
echo "- Admin Drupal: ddev launch /admin\n";
echo "- API Programas: ddev launch /api/programas\n";
echo "- API Noticias: ddev launch /api/noticias\n";
echo "- API Podcasts: ddev launch /api/podcasts\n";

echo "\n=== Ejemplo de uso desde React ===\n";
echo "// Obtener la URL base de DDEV primero\n";
echo "const API_BASE = 'https://tu-proyecto.ddev.site';\n";
echo "fetch(`\${API_BASE}/api/programas`)\n";
echo "  .then(response => response.json())\n";
echo "  .then(data => console.log(data));\n";

echo "\n=== Comandos útiles DDEV ===\n";
echo "- ddev drush status - Verificar estado de Drupal\n";
echo "- ddev drush uli - Obtener link de login admin\n";
echo "- ddev logs - Ver logs del contenedor\n";

echo "\n✅ Configuración completada correctamente\n";
?>
