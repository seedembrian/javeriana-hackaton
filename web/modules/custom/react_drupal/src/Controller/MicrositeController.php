<?php

namespace Drupal\react_drupal\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\File\FileSystemInterface;
use Drupal\react_drupal\Service\MicrositeManager;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Drupal\Core\Access\AccessResult;
use Drupal\Core\Routing\Access\AccessInterface;
use Drupal\Core\Session\AccountInterface;

/**
 * Controlador para renderizar micrositios React.
 */
class MicrositeController extends ControllerBase {

  /**
   * El servicio microsite_manager.
   *
   * @var \Drupal\react_drupal\Service\MicrositeManager
   */
  protected $micrositeManager;

  /**
   * El servicio file_system.
   *
   * @var \Drupal\Core\File\FileSystemInterface
   */
  protected $fileSystem;

  /**
   * Constructor para MicrositeController.
   *
   * @param \Drupal\react_drupal\Service\MicrositeManager $microsite_manager
   *   El servicio microsite_manager.
   * @param \Drupal\Core\File\FileSystemInterface $file_system
   *   El servicio file_system.
   */
  public function __construct(
    MicrositeManager $microsite_manager,
    FileSystemInterface $file_system
  ) {
    $this->micrositeManager = $microsite_manager;
    $this->fileSystem = $file_system;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('react_drupal.microsite_manager'),
      $container->get('file_system')
    );
  }

  /**
   * Renderiza un micrositio React.
   *
   * @param string $path
   *   Ruta del micrositio o nombre de la máquina.
   * @param string $microsite_name
   *   Nombre del micrositio (para rutas directas).
   * @param string $subpath
   *   Sub-ruta dentro del micrositio (para SPAs).
   *
   * @return \Symfony\Component\HttpFoundation\Response
   *   Respuesta HTTP.
   */
  public function renderMicrosite($path = NULL, $microsite_name = NULL, $subpath = NULL) {
    // Determinar qué parámetro usar para buscar el micrositio
    $search_key = $path;
    if (empty($search_key) && !empty($microsite_name)) {
      $search_key = $microsite_name;
      $this->messenger()->addStatus($this->t('Accediendo al micrositio por ruta directa: @name', ['@name' => $microsite_name]));
    }
    
    // Registrar la solicitud original para depuración
    \Drupal::logger('react_drupal')->debug('Solicitud original: path=@path, microsite_name=@name, subpath=@subpath', [
      '@path' => $path ?? 'null',
      '@name' => $microsite_name ?? 'null',
      '@subpath' => $subpath ?? 'null',
    ]);
    
    // Si hay subpath, significa que es una ruta SPA interna
    if (!empty($subpath)) {
      \Drupal::logger('react_drupal')->notice('Sirviendo SPA para ruta interna: @microsite/@subpath', [
        '@microsite' => $microsite_name ?? $path ?? 'unknown',
        '@subpath' => $subpath,
      ]);
    }
    
    $clean_path = trim($search_key, '/');
    \Drupal::logger('react_drupal')->debug('Buscando micrositio con clave: @key', ['@key' => $clean_path ?? 'null']);
    
    // Intentar todas las variaciones posibles para encontrar el micrositio
    $microsite = NULL;
    
    // 1. Intentar con el nombre exacto (seedem)
    $microsite = $this->micrositeManager->getMicrositeByMachineName($clean_path);
    if ($microsite) {
      \Drupal::logger('react_drupal')->debug('Micrositio encontrado por nombre de máquina exacto: @name', ['@name' => $clean_path ?? 'null']);
    }
    
    // 2. Si no se encuentra, intentar por ruta
    if (!$microsite) {
      $microsite = $this->micrositeManager->getMicrositeByPath($clean_path);
      if ($microsite) {
        \Drupal::logger('react_drupal')->debug('Micrositio encontrado por ruta: @path', ['@path' => $clean_path ?? 'null']);
      }
    }
    
    // 3. Caso especial para "seedem" -> "seed"
    if (!$microsite && ($clean_path === 'seedem' || $clean_path === 'seed')) {
      // Probar con ambos nombres
      $try_names = ['seedem', 'seed'];
      foreach ($try_names as $try_name) {
        if ($try_name === $clean_path) continue; // Ya lo intentamos
        
        \Drupal::logger('react_drupal')->notice('Intentando con nombre alternativo: @name', ['@name' => $try_name ?? 'null']);
        $microsite = $this->micrositeManager->getMicrositeByMachineName($try_name);
        if ($microsite) {
          \Drupal::logger('react_drupal')->notice('Micrositio encontrado con nombre alternativo: @name', ['@name' => $try_name ?? 'null']);
          break;
        }
      }
    }
    
    // 4. Intentar con variaciones de mayúsculas/minúsculas
    if (!$microsite) {
      $lowercase_key = strtolower($clean_path);
      if ($lowercase_key !== $clean_path) {
        \Drupal::logger('react_drupal')->debug('Intentando con nombre en minúsculas: @name', ['@name' => $lowercase_key ?? 'null']);
        $microsite = $this->micrositeManager->getMicrositeByMachineName($lowercase_key);
        if (!$microsite) {
          $microsite = $this->micrositeManager->getMicrositeByPath($lowercase_key);
        }
      }
    }
    
    // Si no se encuentra el micrositio después de todos los intentos
    if (!$microsite) {
      \Drupal::logger('react_drupal')->error('Micrositio no encontrado: @key', ['@key' => $clean_path ?? 'null']);
      throw new NotFoundHttpException('Micrositio no encontrado: ' . $clean_path);
    }
    
    // Construir ruta al archivo index
    $index_path = $microsite->directory . '/' . $microsite->index_file;
    $real_path = $this->fileSystem->realpath($index_path);
    
    // Si el archivo index.html no existe en la ruta especificada, intentar alternativas
    if (!file_exists($real_path)) {
      // Alternativa 1: Buscar index.html directamente en la raíz del micrositio
      $alt_index_path = $microsite->directory . '/index.html';
      $alt_real_path = $this->fileSystem->realpath($alt_index_path);
      
      if (file_exists($alt_real_path)) {
        \Drupal::logger('react_drupal')->notice(
          'Usando archivo index.html alternativo en la raíz: @path', 
          ['@path' => $alt_index_path]
        );
        $real_path = $alt_real_path;
      } else {
        throw new NotFoundHttpException('No se encontró el archivo index.html');
      }
    }
    
    // Leer el contenido del archivo index.html
    $content = file_get_contents($real_path);
    
    // Obtener la URL base del sitio
    $base_url = \Drupal::request()->getSchemeAndHttpHost();
    
    // Determinar la ruta a los assets
    $assets_path = '';
    
    // Verificar si existe la carpeta dist/assets
    if (file_exists($this->fileSystem->realpath($microsite->directory . '/dist/assets'))) {
      $assets_path = '/sites/default/files/react_microsites/' . $microsite->machine_name . '/dist/assets';
      \Drupal::logger('react_drupal')->debug('Usando ruta de assets dist/assets: @path', ['@path' => $assets_path]);
    } 
    // Si no, verificar si existe la carpeta assets
    elseif (file_exists($this->fileSystem->realpath($microsite->directory . '/assets'))) {
      $assets_path = '/sites/default/files/react_microsites/' . $microsite->machine_name . '/assets';
      \Drupal::logger('react_drupal')->debug('Usando ruta de assets directa: @path', ['@path' => $assets_path]);
    }
    
    // Si no se encuentra ninguna carpeta de assets, mostrar advertencia
    if (empty($assets_path)) {
      \Drupal::logger('react_drupal')->warning('No se encontró ninguna carpeta de assets para el micrositio: @name', ['@name' => $microsite->machine_name]);
    }
    
    // Reescribir las rutas de los assets
    if (!empty($assets_path)) {
      // Registrar el HTML original para depuración
      \Drupal::logger('react_drupal')->debug('HTML original: @html', ['@html' => $content ? substr($content, 0, 500) . '...' : 'null']);

      // Usar un enfoque más robusto para la reescritura de rutas
      
      // Capturar todas las ocurrencias de src="/assets/..." (rutas absolutas)
      $content = preg_replace('#src=(["\'])\/assets\/([^"\']*)(["\'])#', 'src=$1' . $assets_path . '/$2$3', $content);
      
      // Capturar todas las ocurrencias de href="/assets/..." (rutas absolutas)
      $content = preg_replace('#href=(["\'])\/assets\/([^"\']*)(["\'])#', 'href=$1' . $assets_path . '/$2$3', $content);
      
      // Reemplazar referencias relativas a assets/ (rutas relativas)
      $content = preg_replace('#(["\'])assets\/([^"\']*)(["\'])#', '$1' . $assets_path . '/$2$3', $content);
      
      // Corregir cualquier duplicación de rutas
      $content = str_replace($assets_path . '/assets/', $assets_path . '/', $content);
      $content = str_replace($assets_path . '//assets/', $assets_path . '/', $content);
      
      // Registrar el HTML reescrito para depuración
      \Drupal::logger('react_drupal')->debug('HTML reescrito: @html', ['@html' => $content ? substr($content, 0, 500) . '...' : 'null']);
      \Drupal::logger('react_drupal')->notice('Rutas de assets reescritas de /assets/ a @path', ['@path' => $assets_path]);
    }
    
    // No modificar el HTML - servir la aplicación React tal como está
    \Drupal::logger('react_drupal')->notice('Sirviendo micrositio React sin modificaciones desde: @path', ['@path' => '/' . $microsite->machine_name]);
    
    // Crear respuesta HTTP
    $response = new Response();
    $response->setContent($content);
    $response->headers->set('Content-Type', 'text/html');
    
    return $response;
  }

  /**
   * Sirve un archivo estático de un micrositio.
   *
   * @param string $microsite_path
   *   Ruta del micrositio.
   * @param string $file_path
   *   Ruta del archivo dentro del micrositio.
   *
   * @return \Symfony\Component\HttpFoundation\Response
   *   Respuesta HTTP.
   */
  public function serveStaticFile($microsite_path, $file_path) {
    // Buscar el micrositio por su ruta
    $microsite = $this->micrositeManager->getMicrositeByPath($microsite_path);
    
    if (!$microsite) {
      throw new NotFoundHttpException();
    }
    
    // Construir ruta al archivo
    $static_file_path = $microsite->directory . '/' . $file_path;
    $real_path = $this->fileSystem->realpath($static_file_path);
    
    // Si el archivo no existe, intentar buscarlo en la carpeta dist
    if (!file_exists($real_path)) {
      // Si la ruta comienza con 'assets/', intentar con 'dist/assets/'
      if (strpos($file_path, 'assets/') === 0) {
        $dist_file_path = $microsite->directory . '/dist/' . $file_path;
        $real_path = $this->fileSystem->realpath($dist_file_path);
        
        if (file_exists($real_path)) {
          // Encontramos el archivo en la carpeta dist
          $this->messenger()->addStatus($this->t('Sirviendo archivo desde dist: @path', ['@path' => $dist_file_path]));
        } else {
          throw new NotFoundHttpException();
        }
      } else {
        throw new NotFoundHttpException();
      }
    }
    
    // Determinar el tipo MIME
    $mime_type = $this->getMimeType($real_path);
    
    // Crear respuesta de archivo binario
    $response = new BinaryFileResponse($real_path);
    $response->headers->set('Content-Type', $mime_type);
    
    return $response;
  }

  /**
   * Sirve un archivo de assets directamente desde la ruta /assets/
   *
   * @param string $file_path
   *   Ruta del archivo dentro de assets.
   *
   * @return \Symfony\Component\HttpFoundation\Response
   *   Respuesta HTTP.
   */
  public function serveAsset($file_path) {
    // Registrar la solicitud de asset para depuración
    \Drupal::logger('react_drupal')->debug('Solicitud de asset: @path', ['@path' => $file_path ?? 'null']);
    
    // Extraer el nombre del archivo sin la ruta
    $filename = basename($file_path);
    \Drupal::logger('react_drupal')->debug('Nombre del archivo solicitado: @name', ['@name' => $filename ?? 'null']);
    
    // Buscar todos los micrositios activos
    $microsites = $this->micrositeManager->getAllMicrosites();
    
    if (empty($microsites)) {
      \Drupal::logger('react_drupal')->error('No se encontraron micrositios activos');
      throw new NotFoundHttpException('No se encontraron micrositios activos');
    }
    
    \Drupal::logger('react_drupal')->debug('Micrositios encontrados: @count', ['@count' => count($microsites) ?? 0]);
    
    // Priorizar micrositios específicos (seedem y seed)
    $priority_microsites = [];
    $other_microsites = [];
    
    // Separar micrositios prioritarios
    foreach ($microsites as $microsite) {
      if ($microsite->machine_name === 'seedem' || $microsite->machine_name === 'seed') {
        $priority_microsites[] = $microsite;
      } else {
        $other_microsites[] = $microsite;
      }
    }
    
    // Combinar los arrays para que los prioritarios vayan primero
    $ordered_microsites = array_merge($priority_microsites, $other_microsites);
    
    // Iterar sobre todos los micrositios en orden de prioridad
    foreach ($ordered_microsites as $microsite) {
      \Drupal::logger('react_drupal')->debug('Buscando asset en micrositio: @name', ['@name' => $microsite->machine_name ?? 'null']);
      
      // Intentar múltiples ubicaciones para el archivo
      $possible_paths = [
        // 1. Directamente en /assets/
        $microsite->directory . '/assets/' . $file_path,
        // 2. En /dist/assets/
        $microsite->directory . '/dist/assets/' . $file_path,
        // 3. Solo el nombre del archivo en /assets/
        $microsite->directory . '/assets/' . $filename,
        // 4. Solo el nombre del archivo en /dist/assets/
        $microsite->directory . '/dist/assets/' . $filename,
      ];
      
      // Intentar cada ruta posible
      foreach ($possible_paths as $asset_path) {
        $real_path = $this->fileSystem->realpath($asset_path);
        \Drupal::logger('react_drupal')->debug('Intentando ruta: @path', ['@path' => $asset_path ?? 'null']);
        
        if ($real_path && file_exists($real_path)) {
          \Drupal::logger('react_drupal')->info('Asset encontrado en @microsite: @path', [
            '@microsite' => $microsite->machine_name ?? 'null',
            '@path' => $asset_path ?? 'null'
          ]);
          $mime_type = $this->getMimeType($real_path);
          $response = new BinaryFileResponse($real_path);
          $response->headers->set('Content-Type', $mime_type);
          return $response;
        }
      }
      
      // Búsqueda recursiva en cualquier subcarpeta
      $search_dirs = [
        $this->fileSystem->realpath($microsite->directory . '/assets'),
        $this->fileSystem->realpath($microsite->directory . '/dist/assets'),
      ];
      
      foreach ($search_dirs as $base_dir) {
        if ($base_dir && is_dir($base_dir)) {
          $found_files = [];
          $this->findFilesByName($base_dir, $filename, $found_files);
          
          if (!empty($found_files)) {
            $real_path = reset($found_files); // Tomar el primer archivo encontrado
            \Drupal::logger('react_drupal')->info('Asset encontrado por búsqueda recursiva en @microsite: @path', [
              '@microsite' => $microsite->machine_name ?? 'null',
              '@path' => $real_path ?? 'null'
            ]);
            $mime_type = $this->getMimeType($real_path);
            $response = new BinaryFileResponse($real_path);
            $response->headers->set('Content-Type', $mime_type);
            return $response;
          }
        }
      }
    }
    
    // Si no se encontró en seedem, intentar con el resto de micrositios
    foreach ($microsites as $microsite) {
      if ($microsite->machine_name === 'seedem') {
        continue; // Ya lo intentamos antes
      }
      
      \Drupal::logger('react_drupal')->debug('Buscando asset en micrositio: @name', ['@name' => $microsite->machine_name ?? 'null']);
      
      // NUEVO: Buscar el archivo por nombre en cualquier subcarpeta
      $base_dir = $this->fileSystem->realpath($microsite->directory);
      if ($base_dir && is_dir($base_dir)) {
        $found_files = [];
        $this->findFilesByName($base_dir, $filename, $found_files);
        
        if (!empty($found_files)) {
          $real_path = reset($found_files); // Tomar el primer archivo encontrado
          \Drupal::logger('react_drupal')->info('Asset encontrado por nombre en @microsite: @path', [
            '@microsite' => $microsite->machine_name ?? 'null',
            '@path' => $real_path ?? 'null'
          ]);
          $mime_type = $this->getMimeType($real_path);
          $response = new BinaryFileResponse($real_path);
          $response->headers->set('Content-Type', $mime_type);
          return $response;
        }
      }
      
      // Primero intentar en la ruta assets directamente (estructura más común)
      $asset_path = $microsite->directory . '/assets/' . $file_path;
      $real_path = $this->fileSystem->realpath($asset_path);
      \Drupal::logger('react_drupal')->debug('Intentando ruta: @path', ['@path' => $asset_path ?? 'null']);
      
      if ($real_path && file_exists($real_path)) {
        \Drupal::logger('react_drupal')->info('Asset encontrado en: @path', ['@path' => $asset_path ?? 'null']);
        // Determinar el tipo MIME
        $mime_type = $this->getMimeType($real_path);
        
        // Crear respuesta de archivo binario
        $response = new BinaryFileResponse($real_path);
        $response->headers->set('Content-Type', $mime_type);
        
        return $response;
      }
    }
    
    // Si llegamos aquí, no se encontró el asset en ningún micrositio
    \Drupal::logger('react_drupal')->error('Asset no encontrado: @path', ['@path' => $file_path ?? 'null']);
    throw new NotFoundHttpException('Asset no encontrado: ' . $file_path);
  }

  /**
   * Determina el tipo MIME de un archivo.
   *
   * @param string $file_path
   *   Ruta al archivo.
   *
   * @return string
   *   Tipo MIME.
   */
  protected function getMimeType($file_path) {
    $extension = pathinfo($file_path, PATHINFO_EXTENSION);
    
    $mime_types = [
      'html' => 'text/html',
      'js' => 'application/javascript',
      'css' => 'text/css',
      'json' => 'application/json',
      'png' => 'image/png',
      'jpg' => 'image/jpeg',
      'jpeg' => 'image/jpeg',
      'gif' => 'image/gif',
      'svg' => 'image/svg+xml',
      'woff' => 'font/woff',
      'woff2' => 'font/woff2',
      'ttf' => 'font/ttf',
      'eot' => 'application/vnd.ms-fontobject',
      'otf' => 'font/otf',
      'ico' => 'image/x-icon',
    ];
    
    return $mime_types[$extension] ?? 'application/octet-stream';
  }
  
  /**
   * Busca archivos por nombre en un directorio y sus subdirectorios.
   *
   * @param string $directory
   *   El directorio donde buscar.
   * @param string $filename
   *   El nombre del archivo a buscar.
   * @param array &$results
   *   Array donde se almacenarán los resultados.
   */
  protected function findFilesByName($directory, $filename, &$results) {
    if (!is_dir($directory)) {
      return;
    }
    
    // Intentar abrir el directorio
    $dir = opendir($directory);
    if (!$dir) {
      return;
    }
    
    // Recorrer todos los archivos y directorios
    while (($file = readdir($dir)) !== false) {
      if ($file == '.' || $file == '..') {
        continue;
      }
      
      $path = $directory . '/' . $file;
      
      // Si es un directorio, buscar recursivamente
      if (is_dir($path)) {
        $this->findFilesByName($path, $filename, $results);
      } 
      // Si es un archivo y coincide con el nombre buscado
      elseif (is_file($path) && $file === $filename) {
        $results[] = $path;
        // Registrar para depuración
        \Drupal::logger('react_drupal')->debug('Archivo encontrado por nombre: @path', ['@path' => $path]);
      }
    }
    
    closedir($dir);
  }

  /**
   * Verifica si una ruta corresponde a un micrositio válido.
   *
   * @param \Drupal\Core\Session\AccountInterface $account
   *   La cuenta del usuario.
   * @param string $microsite_name
   *   El nombre del micrositio en la URL.
   *
   * @return \Drupal\Core\Access\AccessResultInterface
   *   El resultado del acceso.
   */
  public function checkMicrositeAccess(AccountInterface $account, $microsite_name) {
    // Registrar la verificación de acceso para depuración
    \Drupal::logger('react_drupal')->debug('Verificando acceso para micrositio: @name', [
      '@name' => $microsite_name ?? 'null',
    ]);
    
    // Verificar si existe un micrositio con este nombre
    $microsite = $this->micrositeManager->getMicrositeByMachineName($microsite_name);
    if ($microsite) {
      \Drupal::logger('react_drupal')->debug('Micrositio encontrado por nombre de máquina: @name', [
        '@name' => $microsite_name ?? 'null',
      ]);
    }
    
    // Si no se encuentra por nombre de máquina, intentar por ruta
    if (!$microsite) {
      $microsite = $this->micrositeManager->getMicrositeByPath($microsite_name);
      if ($microsite) {
        \Drupal::logger('react_drupal')->debug('Micrositio encontrado por ruta: @path', [
          '@path' => $microsite_name ?? 'null',
        ]);
      }
    }
    
    // Intentar con variaciones comunes si aún no se encuentra
    if (!$microsite) {
      // Verificar si es una variación de 'seed' -> 'seedem'
      if ($microsite_name === 'seedem') {
        $microsite = $this->micrositeManager->getMicrositeByMachineName('seed');
        if ($microsite) {
          \Drupal::logger('react_drupal')->notice('Se accedió como "seedem" pero se encontró micrositio "seed"', []);
        }
      }
    }
    
    if ($microsite) {
      // Si existe un micrositio con este nombre, permitir acceso
      \Drupal::logger('react_drupal')->info('Acceso permitido para micrositio: @name (ID: @id)', [
        '@name' => $microsite_name ?? 'null',
        '@id' => $microsite->id ?? 0,
      ]);
      return AccessResult::allowed()->setCacheMaxAge(0);
    }
    
    // Si no existe un micrositio con este nombre, denegar acceso
    // para que Drupal continúe buscando otras rutas
    \Drupal::logger('react_drupal')->warning('Micrositio no encontrado: @name', [
      '@name' => $microsite_name ?? 'null',
    ]);
    return AccessResult::neutral()->setCacheMaxAge(0);
  }
  
  /**
   * Maneja las rutas internas de la aplicación React.
   *
   * @param string $microsite_name
   *   Nombre del micrositio.
   * @param string $subpath
   *   Subruta dentro del micrositio.
   *
   * @return \Symfony\Component\HttpFoundation\Response
   *   Respuesta HTTP.
   */
  public function handleInternalRoute($microsite_name, $subpath = '') {
    // Registrar la solicitud para depuración
    \Drupal::logger('react_drupal')->debug('Manejando ruta interna: @microsite / @subpath', [
      '@microsite' => $microsite_name ?? 'null',
      '@subpath' => $subpath ?? 'null',
    ]);
    
    // Simplemente redirigir al renderizador de micrositios
    // Esto permite que la aplicación React maneje sus rutas internas
    return $this->renderMicrosite(NULL, $microsite_name);
  }
}
