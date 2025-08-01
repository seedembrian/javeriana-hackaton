<?php

namespace Drupal\react_drupal\Routing;

use Drupal\Core\Database\Connection;
use Drupal\Core\Routing\RouteSubscriberBase;
use Drupal\Core\Routing\RoutingEvents;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

/**
 * Suscriptor para registrar rutas dinámicas para micrositios React.
 */
class MicrositeRouteSubscriber extends RouteSubscriberBase {

  /**
   * La conexión a la base de datos.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructor para MicrositeRouteSubscriber.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   La conexión a la base de datos.
   */
  public function __construct(Connection $database) {
    $this->database = $database;
  }

  /**
   * {@inheritdoc}
   */
  protected function alterRoutes(RouteCollection $collection) {
    // Verificar si la tabla existe
    if (!$this->database->schema()->tableExists('react_drupal_microsites')) {
      return;
    }

    // Obtener todos los micrositios
    $microsites = $this->database->select('react_drupal_microsites', 'm')
      ->fields('m', ['path'])
      ->execute()
      ->fetchAll();

    // Crear rutas para cada micrositio
    foreach ($microsites as $microsite) {
      $path = $microsite->path;
      
      // Ruta para la página principal del micrositio
      $route = new Route(
        '/' . $path,
        [
          '_controller' => '\Drupal\react_drupal\Controller\MicrositeController::renderMicrosite',
          '_title' => 'React Microsite',
          'path' => $path,
        ],
        [
          '_permission' => 'access content',
        ]
      );
      $collection->add('react_drupal.microsite.' . str_replace('/', '_', $path), $route);
      
      // Ruta para archivos estáticos del micrositio
      $static_route = new Route(
        '/' . $path . '/{file_path}',
        [
          '_controller' => '\Drupal\react_drupal\Controller\MicrositeController::serveStaticFile',
          'microsite_path' => $path,
        ],
        [
          '_permission' => 'access content',
          'file_path' => '.+',
        ]
      );
      $collection->add('react_drupal.microsite_static.' . str_replace('/', '_', $path), $static_route);
    }
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    $events = parent::getSubscribedEvents();
    // Necesitamos que esto se ejecute después de que se hayan cargado todas las rutas
    $events[RoutingEvents::ALTER] = ['onAlterRoutes', -200];
    return $events;
  }

}
