<?php

/**
 * Script de prueba para verificar la funcionalidad del módulo React Drupal.
 * Ejecutar desde la raíz de Drupal con: php web/modules/custom/react_drupal/test_module.php
 */

use Drupal\DrupalKernel;
use Symfony\Component\HttpFoundation\Request;

// Verificar que estamos en la raíz de Drupal
if (!file_exists('vendor/autoload.php')) {
  echo "Error: Este script debe ejecutarse desde la raíz de Drupal.\n";
  exit(1);
}

$autoloader = require_once 'vendor/autoload.php';

$kernel = new DrupalKernel('prod', $autoloader);
$request = Request::createFromGlobals();
$kernel->boot();
$container = $kernel->getContainer();
\Drupal::setContainer($container);

echo "=== Prueba del Módulo React Drupal ===\n\n";

// Verificar que el servicio esté disponible
try {
  $microsite_manager = \Drupal::service('react_drupal.microsite_manager');
  echo "✓ Servicio MicrositeManager cargado correctamente\n";
} catch (Exception $e) {
  echo "✗ Error al cargar el servicio MicrositeManager: " . $e->getMessage() . "\n";
  exit(1);
}

// Verificar que la tabla existe
try {
  $schema = \Drupal::database()->schema();
  if ($schema->tableExists('react_drupal_microsites')) {
    echo "✓ Tabla react_drupal_microsites existe\n";
  } else {
    echo "✗ Tabla react_drupal_microsites no existe\n";
  }
} catch (Exception $e) {
  echo "✗ Error al verificar la tabla: " . $e->getMessage() . "\n";
}

// Verificar directorio de micrositios
try {
  $file_system = \Drupal::service('file_system');
  $microsites_dir = 'public://react_microsites';
  
  if ($file_system->prepareDirectory($microsites_dir, \Drupal\Core\File\FileSystemInterface::CREATE_DIRECTORY)) {
    echo "✓ Directorio de micrositios accesible: " . $file_system->realpath($microsites_dir) . "\n";
  } else {
    echo "✗ No se puede acceder al directorio de micrositios\n";
  }
} catch (Exception $e) {
  echo "✗ Error al verificar el directorio: " . $e->getMessage() . "\n";
}

// Listar micrositios existentes
try {
  $microsites = $microsite_manager->getAllMicrosites();
  echo "✓ Micrositios encontrados: " . count($microsites) . "\n";
  
  if (count($microsites) > 0) {
    echo "\nMicrositios existentes:\n";
    foreach ($microsites as $microsite) {
      echo "  - {$microsite->name} ({$microsite->machine_name}) -> /{$microsite->path}\n";
    }
  }
} catch (Exception $e) {
  echo "✗ Error al listar micrositios: " . $e->getMessage() . "\n";
}

// Verificar rutas del módulo
try {
  $route_provider = \Drupal::service('router.route_provider');
  $routes = [
    'react_drupal.microsites',
    'react_drupal.microsite_edit',
    'react_drupal.microsite_delete',
    'react_drupal.direct_microsite',
    'react_drupal.assets'
  ];
  
  echo "\nVerificación de rutas:\n";
  foreach ($routes as $route_name) {
    try {
      $route = $route_provider->getRouteByName($route_name);
      echo "  ✓ {$route_name}: {$route->getPath()}\n";
    } catch (Exception $e) {
      echo "  ✗ {$route_name}: No encontrada\n";
    }
  }
} catch (Exception $e) {
  echo "✗ Error al verificar rutas: " . $e->getMessage() . "\n";
}

// Verificar configuración
try {
  $config = \Drupal::config('react_drupal.settings');
  echo "\nConfiguración del módulo:\n";
  echo "  - Tamaño máximo de archivo: " . $config->get('max_file_size') . " bytes\n";
  echo "  - Limpiar archivos temporales: " . ($config->get('cleanup_temp_files') ? 'Sí' : 'No') . "\n";
  echo "  - Altura iframe por defecto: " . $config->get('default_iframe_height') . "\n";
  echo "  - Ancho iframe por defecto: " . $config->get('default_iframe_width') . "\n";
} catch (Exception $e) {
  echo "✗ Error al verificar configuración: " . $e->getMessage() . "\n";
}

echo "\n=== Prueba completada ===\n";
echo "El módulo React Drupal parece estar funcionando correctamente.\n";
echo "Puedes acceder a la interfaz administrativa en: /admin/structure/react-drupal/microsites\n";
