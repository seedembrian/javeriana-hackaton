<?php

/**
 * Script simple para probar si Drupal está funcionando correctamente
 */

// Cambiar al directorio web
chdir(__DIR__ . '/web');

// Incluir el autoloader de Drupal
require_once 'autoload.php';

// Importar clases necesarias
use Drupal\Core\DrupalKernel;
use Symfony\Component\HttpFoundation\Request;

try {
    // Inicializar Drupal

    $autoloader = require_once 'autoload.php';
    $request = Request::createFromGlobals();
    $kernel = DrupalKernel::createFromRequest($request, $autoloader, 'prod');
    $kernel->boot();

    echo "✅ Drupal está funcionando correctamente\n";
    echo "✅ Configuración cargada sin errores\n";

    // Verificar si los módulos REST están habilitados
    $moduleHandler = \Drupal::service('module_handler');
    
    $required_modules = ['rest', 'serialization', 'basic_auth', 'hal'];
    foreach ($required_modules as $module) {
        if ($moduleHandler->moduleExists($module)) {
            echo "✅ Módulo '$module' está habilitado\n";
        } else {
            echo "❌ Módulo '$module' NO está habilitado\n";
        }
    }

    // Verificar módulo personalizado
    if ($moduleHandler->moduleExists('radio_javeriana_api')) {
        echo "✅ Módulo 'radio_javeriana_api' está habilitado\n";
    } else {
        echo "❌ Módulo 'radio_javeriana_api' NO está habilitado\n";
    }

    echo "\n🎉 Prueba completada exitosamente\n";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "📍 Archivo: " . $e->getFile() . " línea " . $e->getLine() . "\n";
    exit(1);
}
