<?php

namespace Drupal\radio_javeriana_api\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\node\NodeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Controlador para las APIs personalizadas de Radio Javeriana.
 */
class RadioJaverianaApiController extends ControllerBase {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs a RadioJaverianaApiController object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager) {
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager')
    );
  }

  /**
   * Retorna programas destacados.
   */
  public function programasDestacados() {
    $nodes = $this->getNodesByTypeAndField('programa', 'field_destacado', 1);
    return new JsonResponse($this->formatNodes($nodes));
  }

  /**
   * Retorna noticias destacadas.
   */
  public function noticiasDestacadas() {
    $nodes = $this->getNodesByTypeAndField('noticia', 'field_destacado', 1);
    return new JsonResponse($this->formatNodes($nodes));
  }

  /**
   * Retorna podcasts destacados.
   */
  public function podcastsDestacados() {
    $nodes = $this->getNodesByTypeAndField('podcast', 'field_destacado', 1);
    return new JsonResponse($this->formatNodes($nodes));
  }

  /**
   * Retorna programas por categoría.
   */
  public function programasPorCategoria($categoria) {
    $nodes = $this->getNodesByTypeAndField('programa', 'field_categoria', $categoria);
    return new JsonResponse($this->formatNodes($nodes));
  }

  /**
   * Retorna noticias por categoría.
   */
  public function noticiasPorCategoria($categoria) {
    $nodes = $this->getNodesByTypeAndField('noticia', 'field_categoria', $categoria);
    return new JsonResponse($this->formatNodes($nodes));
  }

  /**
   * Retorna podcasts más populares (por reproducciones).
   */
  public function podcastsPopulares() {
    $node_storage = $this->entityTypeManager->getStorage('node');
    
    $query = $node_storage->getQuery()
      ->condition('type', 'podcast')
      ->condition('status', 1)
      ->sort('field_reproducciones', 'DESC')
      ->range(0, 10)
      ->accessCheck(TRUE);
    
    $nids = $query->execute();
    $nodes = $node_storage->loadMultiple($nids);
    
    return new JsonResponse($this->formatNodes($nodes));
  }

  /**
   * Helper para obtener nodos por tipo y campo.
   */
  private function getNodesByTypeAndField($type, $field, $value) {
    $node_storage = $this->entityTypeManager->getStorage('node');
    
    $query = $node_storage->getQuery()
      ->condition('type', $type)
      ->condition('status', 1)
      ->condition($field, $value)
      ->sort('created', 'DESC')
      ->range(0, 20)
      ->accessCheck(TRUE);
    
    $nids = $query->execute();
    return $node_storage->loadMultiple($nids);
  }

  /**
   * Formatea los nodos para JSON.
   */
  private function formatNodes($nodes) {
    $data = [];
    
    foreach ($nodes as $node) {
      if ($node instanceof NodeInterface) {
        $item = [
          'id' => $node->id(),
          'title' => $node->getTitle(),
          'type' => $node->bundle(),
          'created' => date('Y-m-d\TH:i:s', $node->getCreatedTime()),
          'changed' => date('Y-m-d\TH:i:s', $node->getChangedTime()),
        ];

        // Campos comunes
        if ($node->hasField('field_imagen_destacada') && !$node->get('field_imagen_destacada')->isEmpty()) {
          $image = $node->get('field_imagen_destacada')->first();
          if ($image) {
            $file = $image->entity;
            if ($file) {
              $item['imagen_destacada'] = file_create_url($file->getFileUri());
            }
          }
        }

        if ($node->hasField('field_destacado')) {
          $item['destacado'] = (bool) $node->get('field_destacado')->value;
        }

        // Campos específicos por tipo
        switch ($node->bundle()) {
          case 'programa':
            if ($node->hasField('field_categoria')) {
              $item['categoria'] = $node->get('field_categoria')->value;
            }
            if ($node->hasField('field_descripcion')) {
              $item['descripcion'] = $node->get('field_descripcion')->value;
            }
            if ($node->hasField('field_equipo_periodistico')) {
              $item['equipo_periodistico'] = $node->get('field_equipo_periodistico')->value;
            }
            break;

          case 'noticia':
            if ($node->hasField('field_categoria')) {
              $item['categoria'] = $node->get('field_categoria')->value;
            }
            if ($node->hasField('field_contenido')) {
              $contenido = $node->get('field_contenido')->first();
              if ($contenido) {
                $item['contenido'] = $contenido->value;
                $item['resumen'] = $contenido->summary;
              }
            }
            if ($node->hasField('field_tiempo_lectura')) {
              $item['tiempo_lectura'] = $node->get('field_tiempo_lectura')->value;
            }
            break;

          case 'podcast':
            if ($node->hasField('field_descripcion')) {
              $item['descripcion'] = $node->get('field_descripcion')->value;
            }
            if ($node->hasField('field_duracion')) {
              $item['duracion'] = $node->get('field_duracion')->value;
            }
            if ($node->hasField('field_reproducciones')) {
              $item['reproducciones'] = $node->get('field_reproducciones')->value;
            }
            if ($node->hasField('field_archivo_audio') && !$node->get('field_archivo_audio')->isEmpty()) {
              $audio = $node->get('field_archivo_audio')->first();
              if ($audio) {
                $file = $audio->entity;
                if ($file) {
                  $item['archivo_audio'] = file_create_url($file->getFileUri());
                }
              }
            }
            break;
        }

        $data[] = $item;
      }
    }

    return [
      'data' => $data,
      'count' => count($data),
      'timestamp' => date('Y-m-d\TH:i:s'),
    ];
  }

}
