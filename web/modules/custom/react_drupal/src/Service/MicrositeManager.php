<?php

namespace Drupal\react_drupal\Service;

use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Path\PathValidatorInterface;
use Drupal\Core\Routing\RouteBuilderInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\paragraphs\Entity\ParagraphsType;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\Core\Field\FieldStorageDefinitionInterface;

/**
 * Servicio para gestionar micrositios React.
 */
class MicrositeManager {

  use StringTranslationTrait;

  /**
   * La conexión a la base de datos.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * El servicio entity_type.manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * El servicio file_system.
   *
   * @var \Drupal\Core\File\FileSystemInterface
   */
  protected $fileSystem;

  /**
   * El servicio logger.
   *
   * @var \Drupal\Core\Logger\LoggerChannelInterface
   */
  protected $logger;

  /**
   * El servicio messenger.
   *
   * @var \Drupal\Core\Messenger\MessengerInterface
   */
  protected $messenger;

  /**
   * El servicio path.validator.
   *
   * @var \Drupal\Core\Path\PathValidatorInterface
   */
  protected $pathValidator;

  /**
   * El servicio router.builder.
   *
   * @var \Drupal\Core\Routing\RouteBuilderInterface
   */
  protected $routeBuilder;

  /**
   * Constructor para MicrositeManager.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   La conexión a la base de datos.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   El servicio entity_type.manager.
   * @param \Drupal\Core\File\FileSystemInterface $file_system
   *   El servicio file_system.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger_factory
   *   El servicio logger.factory.
   * @param \Drupal\Core\Messenger\MessengerInterface $messenger
   *   El servicio messenger.
   * @param \Drupal\Core\Path\PathValidatorInterface $path_validator
   *   El servicio path.validator.
   * @param \Drupal\Core\Routing\RouteBuilderInterface $route_builder
   *   El servicio router.builder.
   */
  public function __construct(
    Connection $database,
    EntityTypeManagerInterface $entity_type_manager,
    FileSystemInterface $file_system,
    LoggerChannelFactoryInterface $logger_factory,
    MessengerInterface $messenger,
    PathValidatorInterface $path_validator,
    RouteBuilderInterface $route_builder
  ) {
    $this->database = $database;
    $this->entityTypeManager = $entity_type_manager;
    $this->fileSystem = $file_system;
    $this->logger = $logger_factory->get('react_drupal');
    $this->messenger = $messenger;
    $this->pathValidator = $path_validator;
    $this->routeBuilder = $route_builder;
  }

  /**
   * Crea un nuevo micrositio.
   *
   * @param array $data
   *   Datos del micrositio.
   *
   * @return int|bool
   *   ID del micrositio creado o FALSE en caso de error.
   */
  public function createMicrosite(array $data) {
    try {
      // Crear la tabla si no existe
      $this->ensureTableExists();
      
      // Insertar datos del micrositio
      $id = $this->database->insert('react_drupal_microsites')
        ->fields([
          'name' => $data['name'],
          'machine_name' => $data['machine_name'],
          'description' => $data['description'] ?? '',
          'path' => $data['path'],
          'directory' => $data['directory'],
          'index_file' => $data['index_file'] ?? 'index.html',
          'content_type' => $data['content_type'] ?? NULL,
          'created' => $data['created'] ?? time(),
          'updated' => time(),
        ])
        ->execute();
      
      // Reconstruir rutas para que el micrositio sea accesible
      $this->routeBuilder->rebuild();
      
      $this->logger->notice('Micrositio creado: @name', ['@name' => $data['name'] ?? 'null']);
      
      return $id;
    }
    catch (\Exception $e) {
      $this->logger->error('Error al crear micrositio: @error', ['@error' => $e->getMessage() ?? 'null']);
      return FALSE;
    }
  }

  /**
   * Actualiza un micrositio existente.
   *
   * @param int $id
   *   ID del micrositio.
   * @param array $data
   *   Datos a actualizar.
   *
   * @return bool
   *   TRUE si se actualizó correctamente, FALSE en caso contrario.
   */
  public function updateMicrosite($id, array $data) {
    try {
      $fields = [];
      foreach ($data as $key => $value) {
        if ($key !== 'id') {
          $fields[$key] = $value;
        }
      }
      
      $fields['updated'] = time();
      
      $this->database->update('react_drupal_microsites')
        ->fields($fields)
        ->condition('id', $id)
        ->execute();
      
      // Reconstruir rutas si cambió la ruta
      if (isset($data['path'])) {
        $this->routeBuilder->rebuild();
      }
      
      $this->logger->notice('Micrositio actualizado: ID @id', ['@id' => $id ?? 0]);
      
      return TRUE;
    }
    catch (\Exception $e) {
      $this->logger->error('Error al actualizar micrositio: @error', ['@error' => $e->getMessage() ?? 'null']);
      return FALSE;
    }
  }

  /**
   * Elimina un micrositio.
   *
   * @param int $id
   *   ID del micrositio.
   *
   * @return bool
   *   TRUE si se eliminó correctamente, FALSE en caso contrario.
   */
  public function deleteMicrosite($id) {
    try {
      // Obtener información del micrositio antes de eliminarlo
      $microsite = $this->getMicrosite($id);
      if (!$microsite) {
        return FALSE;
      }
      
      // Eliminar archivos del micrositio
      if (!empty($microsite->directory)) {
        $this->fileSystem->deleteRecursive($microsite->directory);
      }
      
      // Eliminar registro de la base de datos
      $this->database->delete('react_drupal_microsites')
        ->condition('id', $id)
        ->execute();
      
      // Reconstruir rutas
      $this->routeBuilder->rebuild();
      
      $this->logger->notice('Micrositio eliminado: @name', ['@name' => $microsite->name ?? 'null']);
      
      return TRUE;
    }
    catch (\Exception $e) {
      $this->logger->error('Error al eliminar micrositio: @error', ['@error' => $e->getMessage() ?? 'null']);
      return FALSE;
    }
  }

  /**
   * Obtiene información de un micrositio.
   *
   * @param int $id
   *   ID del micrositio.
   *
   * @return object|bool
   *   Objeto con información del micrositio o FALSE si no existe.
   */
  public function getMicrosite($id) {
    try {
      $result = $this->database->select('react_drupal_microsites', 'm')
        ->fields('m')
        ->condition('id', $id)
        ->execute()
        ->fetchObject();
      
      return $result ?: FALSE;
    }
    catch (\Exception $e) {
      $this->logger->error('Error al obtener micrositio: @error', ['@error' => $e->getMessage() ?? 'null']);
      return FALSE;
    }
  }

  /**
   * Obtiene un micrositio por su nombre máquina.
   *
   * @param string $machine_name
   *   Nombre máquina del micrositio.
   *
   * @return object|bool
   *   Objeto con información del micrositio o FALSE si no existe.
   */
  public function getMicrositeByMachineName($machine_name) {
    try {
      $result = $this->database->select('react_drupal_microsites', 'm')
        ->fields('m')
        ->condition('machine_name', $machine_name)
        ->execute()
        ->fetchObject();
      
      return $result ?: FALSE;
    }
    catch (\Exception $e) {
      $this->logger->error('Error al obtener micrositio por nombre máquina: @error', ['@error' => $e->getMessage() ?? 'null']);
      return FALSE;
    }
  }

  /**
   * Obtiene un micrositio por su ruta.
   *
   * @param string $path
   *   Ruta del micrositio.
   *
   * @return object|bool
   *   Objeto con información del micrositio o FALSE si no existe.
   */
  public function getMicrositeByPath($path) {
    try {
      // Limpiar la ruta para manejar diferentes formatos
      $clean_path = $path;
      
      // Si la ruta comienza con /react-microsite/, eliminar ese prefijo
      if (strpos($path, '/react-microsite/') === 0) {
        $clean_path = substr($path, strlen('/react-microsite/'));
      }
      
      // Si la ruta comienza con /, eliminar la barra inicial
      if (strpos($clean_path, '/') === 0) {
        $clean_path = substr($clean_path, 1);
      }
      
      // Registrar la ruta limpia para depuración
      if ($this->logger) {
        $this->logger->debug('Buscando micrositio con ruta limpia: @path', ['@path' => $clean_path ?? 'null']);
      }
      
      // Buscar el micrositio por la ruta limpia
      $result = $this->database->select('react_drupal_microsites', 'm')
        ->fields('m')
        ->condition('path', $clean_path)
        ->execute()
        ->fetchObject();
      
      if (!$result) {
        // Si no se encuentra, intentar con la ruta original
        $result = $this->database->select('react_drupal_microsites', 'm')
          ->fields('m')
          ->condition('path', $path)
          ->execute()
          ->fetchObject();
      }
      
      return $result ?: FALSE;
    }
    catch (\Exception $e) {
      if ($this->logger) {
        $this->logger->error('Error al obtener micrositio por ruta: @error', ['@error' => $e->getMessage() ?? 'null']);
      }
      return FALSE;
    }
  }

  /**
   * Obtiene todos los micrositios.
   *
   * @return array
   *   Array de objetos con información de micrositios.
   */
  public function getAllMicrosites() {
    try {
      $result = $this->database->select('react_drupal_microsites', 'm')
        ->fields('m')
        ->orderBy('name', 'ASC')
        ->execute()
        ->fetchAll();
      
      return $result ?: [];
    }
    catch (\Exception $e) {
      $this->logger->error('Error al obtener todos los micrositios: @error', ['@error' => $e->getMessage() ?? 'null']);
      return [];
    }
  }

  /**
   * Verifica si existe un micrositio con el nombre máquina dado.
   *
   * @param string $machine_name
   *   Nombre máquina a verificar.
   *
   * @return bool
   *   TRUE si existe, FALSE en caso contrario.
   */
  public function micrositeExists($machine_name) {
    try {
      $count = $this->database->select('react_drupal_microsites', 'm')
        ->condition('machine_name', $machine_name)
        ->countQuery()
        ->execute()
        ->fetchField();
      
      return (bool) $count;
    }
    catch (\Exception $e) {
      $this->logger->error('Error al verificar existencia de micrositio: @error', ['@error' => $e->getMessage() ?? 'null']);
      return FALSE;
    }
  }

  /**
   * Verifica si una ruta ya está en uso por un micrositio.
   *
   * @param string $path
   *   Ruta a verificar.
   * @param int $exclude_id
   *   ID de micrositio a excluir de la verificación (opcional).
   *
   * @return bool
   *   TRUE si la ruta está en uso, FALSE en caso contrario.
   */
  public function pathExists($path, $exclude_id = NULL) {
    try {
      $query = $this->database->select('react_drupal_microsites', 'm')
        ->condition('path', $path);
      
      if ($exclude_id) {
        $query->condition('id', $exclude_id, '<>');
      }
      
      $count = $query->countQuery()
        ->execute()
        ->fetchField();
      
      return (bool) $count;
    }
    catch (\Exception $e) {
      $this->logger->error('Error al verificar existencia de ruta: @error', ['@error' => $e->getMessage() ?? 'null']);
      return FALSE;
    }
  }

  /**
   * Crea un tipo de párrafo para un micrositio.
   *
   * @param string $machine_name
   *   Nombre máquina del micrositio.
   * @param string $name
   *   Nombre del micrositio.
   * @param string $description
   *   Descripción del micrositio.
   *
   * @return string|bool
   *   ID del tipo de párrafo creado o FALSE en caso de error.
   */
  public function createParagraphType($machine_name, $name, $description) {
    try {
      // Crear ID para el tipo de párrafo
      $paragraph_type_id = 'react_microsite_' . $machine_name;
      
      // Verificar si ya existe
      $existing = $this->entityTypeManager->getStorage('paragraphs_type')
        ->load($paragraph_type_id);
      
      if ($existing) {
        $this->logger->notice('El tipo de párrafo ya existe: @id', ['@id' => $paragraph_type_id ?? 'null']);
        return $paragraph_type_id;
      }
      
      // Crear el tipo de párrafo
      $paragraph_type = ParagraphsType::create([
        'id' => $paragraph_type_id,
        'label' => $this->t('React Microsite: @name', ['@name' => $name]),
        'description' => $description,
      ]);
      $paragraph_type->save();
      
      // Añadir campo para el ID del micrositio
      $this->createMicrositeField($paragraph_type_id, $machine_name);
      
      $this->logger->notice('Tipo de párrafo creado: @id', ['@id' => $paragraph_type_id ?? 'null']);
      
      return $paragraph_type_id;
    }
    catch (\Exception $e) {
      $this->logger->error('Error al crear tipo de párrafo: @error', ['@error' => $e->getMessage() ?? 'null']);
      return FALSE;
    }
  }

  /**
   * Crea un campo para el ID del micrositio en un tipo de párrafo.
   *
   * @param string $paragraph_type_id
   *   ID del tipo de párrafo.
   * @param string $machine_name
   *   Nombre máquina del micrositio.
   */
  protected function createMicrositeField($paragraph_type_id, $machine_name) {
    $field_name = 'field_microsite_id';
    
    // Crear storage del campo si no existe
    if (!FieldStorageConfig::loadByName('paragraph', $field_name)) {
      FieldStorageConfig::create([
        'field_name' => $field_name,
        'entity_type' => 'paragraph',
        'type' => 'string',
        'cardinality' => 1,
        'settings' => [
          'max_length' => 255,
          'is_ascii' => TRUE,
        ],
      ])->save();
    }
    
    // Crear instancia del campo
    if (!FieldConfig::loadByName('paragraph', $paragraph_type_id, $field_name)) {
      FieldConfig::create([
        'field_name' => $field_name,
        'entity_type' => 'paragraph',
        'bundle' => $paragraph_type_id,
        'label' => $this->t('ID del micrositio'),
        'description' => $this->t('Identificador del micrositio React.'),
        'required' => TRUE,
        'default_value' => [
          [
            'value' => $machine_name,
          ],
        ],
      ])->save();
    }
    
    // Configurar form display
    $form_display = $this->entityTypeManager->getStorage('entity_form_display')
      ->load('paragraph.' . $paragraph_type_id . '.default');
    
    if (!$form_display) {
      $form_display = $this->entityTypeManager->getStorage('entity_form_display')
        ->create([
          'targetEntityType' => 'paragraph',
          'bundle' => $paragraph_type_id,
          'mode' => 'default',
          'status' => TRUE,
        ]);
    }
    
    $form_display->setComponent($field_name, [
      'type' => 'string_textfield',
      'weight' => 0,
      'settings' => [
        'size' => 60,
        'placeholder' => '',
      ],
      'third_party_settings' => [],
    ])->save();
    
    // Configurar view display
    $view_display = $this->entityTypeManager->getStorage('entity_view_display')
      ->load('paragraph.' . $paragraph_type_id . '.default');
    
    if (!$view_display) {
      $view_display = $this->entityTypeManager->getStorage('entity_view_display')
        ->create([
          'targetEntityType' => 'paragraph',
          'bundle' => $paragraph_type_id,
          'mode' => 'default',
          'status' => TRUE,
        ]);
    }
    
    $view_display->setComponent($field_name, [
      'type' => 'string',
      'weight' => 0,
      'label' => 'hidden',
      'settings' => [
        'link_to_entity' => FALSE,
      ],
      'third_party_settings' => [],
    ])->save();
  }

  /**
   * Mapea un tipo de React a un tipo de campo de Drupal.
   *
   * @param string $react_type
   *   Tipo de React (por ejemplo, string, number, array, etc.).
   *
   * @return string
   *   Tipo de campo de Drupal correspondiente.
   */
  public function mapReactTypeToDrupalFieldType($react_type) {
    $mapping = [
      'string' => 'string',
      'number' => 'float',
      'integer' => 'integer',
      'boolean' => 'boolean',
      'array' => 'entity_reference',
      'string_array' => 'list_string',
      'object' => 'map',
      'text' => 'text_long',
      'date' => 'datetime',
      'email' => 'email',
      'phone' => 'telephone',
      'url' => 'link',
      'image' => 'image',
      'file' => 'file',
      'reference' => 'entity_reference',
    ];
    
    return isset($mapping[$react_type]) ? $mapping[$react_type] : 'string';
  }

  /**
   * Asegura que la tabla de micrositios exista.
   */
  protected function ensureTableExists() {
    if (!$this->database->schema()->tableExists('react_drupal_microsites')) {
      $this->database->schema()->createTable('react_drupal_microsites', [
        'fields' => [
          'id' => [
            'type' => 'serial',
            'unsigned' => TRUE,
            'not null' => TRUE,
          ],
          'name' => [
            'type' => 'varchar',
            'length' => 255,
            'not null' => TRUE,
          ],
          'machine_name' => [
            'type' => 'varchar',
            'length' => 128,
            'not null' => TRUE,
          ],
          'description' => [
            'type' => 'text',
            'size' => 'medium',
            'not null' => FALSE,
          ],
          'path' => [
            'type' => 'varchar',
            'length' => 255,
            'not null' => TRUE,
          ],
          'directory' => [
            'type' => 'varchar',
            'length' => 255,
            'not null' => TRUE,
          ],
          'index_file' => [
            'type' => 'varchar',
            'length' => 255,
            'not null' => TRUE,
            'default' => 'index.html',
          ],
          'content_type' => [
            'type' => 'varchar',
            'length' => 128,
            'not null' => FALSE,
          ],
          'created' => [
            'type' => 'int',
            'not null' => TRUE,
            'default' => 0,
          ],
          'updated' => [
            'type' => 'int',
            'not null' => TRUE,
            'default' => 0,
          ],
        ],
        'primary key' => ['id'],
        'unique keys' => [
          'machine_name' => ['machine_name'],
          'path' => ['path'],
        ],
        'indexes' => [
          'content_type' => ['content_type'],
        ],
      ]);
      
      $this->logger->notice('Tabla de micrositios creada.');
    }
  }

}
