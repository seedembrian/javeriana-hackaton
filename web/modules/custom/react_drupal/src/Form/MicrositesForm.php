<?php

namespace Drupal\react_drupal\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\File\Exception\FileException;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Url;
use Drupal\Core\Link;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\HtmlCommand;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\Core\Ajax\InvokeCommand;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\react_drupal\Service\MicrositeManager;

/**
 * Formulario para gestionar micrositios React.
 */
class MicrositesForm extends FormBase {

  /**
   * El servicio file_system.
   *
   * @var \Drupal\Core\File\FileSystemInterface
   */
  protected $fileSystem;

  /**
   * El servicio entity_type.manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * El servicio messenger.
   *
   * @var \Drupal\Core\Messenger\MessengerInterface
   */
  protected $messenger;

  /**
   * El servicio module_handler.
   *
   * @var \Drupal\Core\Extension\ModuleHandlerInterface
   */
  protected $moduleHandler;
  
  /**
   * El servicio microsite_manager.
   *
   * @var \Drupal\react_drupal\Service\MicrositeManager
   */
  protected $micrositeManager;

  /**
   * Constructor para MicrositesForm.
   *
   * @param \Drupal\Core\File\FileSystemInterface $file_system
   *   El servicio file_system.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   El servicio entity_type.manager.
   * @param \Drupal\Core\Messenger\MessengerInterface $messenger
   *   El servicio messenger.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $module_handler
   *   El servicio module_handler.
   * @param \Drupal\react_drupal\Service\MicrositeManager $microsite_manager
   *   El servicio microsite_manager.
   */
  public function __construct(
    FileSystemInterface $file_system,
    EntityTypeManagerInterface $entity_type_manager,
    MessengerInterface $messenger,
    ModuleHandlerInterface $module_handler,
    MicrositeManager $microsite_manager
  ) {
    $this->fileSystem = $file_system;
    $this->entityTypeManager = $entity_type_manager;
    $this->messenger = $messenger;
    $this->moduleHandler = $module_handler;
    $this->micrositeManager = $microsite_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('file_system'),
      $container->get('entity_type.manager'),
      $container->get('messenger'),
      $container->get('module_handler'),
      $container->get('react_drupal.microsite_manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'react_drupal_microsites_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    // Añadir CSS y JS para el formulario
    $form['#attached']['library'][] = 'react_drupal/microsites';

    // Contenedor para mensajes AJAX
    $form['messages_container'] = [
      '#type' => 'container',
      '#attributes' => [
        'id' => 'microsites-messages',
      ],
    ];

    // Sección de información
    $form['info'] = [
      '#type' => 'details',
      '#title' => $this->t('Información sobre micrositios React'),
      '#open' => TRUE,
    ];

    $form['info']['description'] = [
      '#markup' => $this->t('
        <p>Esta herramienta te permite crear micrositios a partir de proyectos React compilados (carpeta dist).</p>
        <p>Puedes subir un archivo ZIP que contenga la carpeta dist de tu proyecto React y el sistema lo desplegará como un micrositio en Drupal.</p>
        <p>El micrositio se puede vincular a un tipo de contenido para facilitar su gestión.</p>
      '),
    ];

    // Sección para crear un nuevo micrositio
    $form['create'] = [
      '#type' => 'details',
      '#title' => $this->t('Crear nuevo micrositio'),
      '#open' => TRUE,
    ];

    $form['create']['name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Nombre del micrositio'),
      '#description' => $this->t('Ingrese un nombre descriptivo para el micrositio.'),
      '#required' => TRUE,
    ];

    $form['create']['machine_name'] = [
      '#type' => 'machine_name',
      '#title' => $this->t('Nombre máquina'),
      '#description' => $this->t('Este identificador se usará en URLs y para identificar el micrositio internamente.'),
      '#required' => TRUE,
      '#machine_name' => [
        'exists' => [$this, 'micrositeExists'],
        'source' => ['create', 'name'],
      ],
    ];

    $form['create']['description'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Descripción'),
      '#description' => $this->t('Breve descripción del micrositio.'),
    ];

    // Usamos un campo de archivo simple (no managed_file) para evitar las restricciones de Drupal
    $form['create']['zip_upload'] = [
      '#type' => 'file',
      '#title' => $this->t('Archivo ZIP del proyecto React (carpeta dist)'),
      '#description' => $this->t('Sube un archivo ZIP que contenga la carpeta dist de tu proyecto React compilado.'),
      '#required' => TRUE,
      '#attributes' => ['accept' => '.zip'],
    ];
    
    // Ya no necesitamos modificar la configuración global
    // _react_to_paragraphs_allow_zip_extension();

    $form['create']['index_file'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Archivo de entrada'),
      '#description' => $this->t('Ruta al archivo principal dentro de la carpeta dist (por defecto: index.html).'),
      '#default_value' => 'index.html',
    ];

    $form['create']['path'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Ruta del micrositio'),
      '#description' => $this->t('Ruta donde se accederá al micrositio (ej: micrositios/mi-sitio).'),
      '#required' => TRUE,
      '#field_prefix' => '/',
    ];

    // Opciones para integración con tipos de contenido
    $form['content_type_integration'] = [
      '#type' => 'details',
      '#title' => $this->t('Integración con tipos de contenido'),
      '#open' => TRUE,
    ];

    $content_types = $this->getContentTypes();
    $form['content_type_integration']['content_type'] = [
      '#type' => 'select',
      '#title' => $this->t('Tipo de contenido'),
      '#description' => $this->t('Seleccione un tipo de contenido para integrar este micrositio.'),
      '#options' => $content_types,
      '#empty_option' => $this->t('- Ninguno -'),
    ];

    $form['content_type_integration']['create_paragraph'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Crear tipo de párrafo para este micrositio'),
      '#description' => $this->t('Si se marca, se creará un tipo de párrafo que permitirá incrustar este micrositio en otros contenidos.'),
      '#default_value' => TRUE,
    ];

    // Botón para crear el micrositio
    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Crear micrositio'),
      '#button_type' => 'primary',
    ];

    // Sección para listar micrositios existentes
    $form['existing'] = [
      '#type' => 'details',
      '#title' => $this->t('Micrositios existentes'),
      '#open' => TRUE,
    ];

    $microsites = $this->getMicrosites();
    if (empty($microsites)) {
      $form['existing']['empty'] = [
        '#markup' => $this->t('No hay micrositios creados todavía.'),
      ];
    }
    else {
      $header = [
        'name' => $this->t('Nombre'),
        'path' => $this->t('Ruta'),
        'created' => $this->t('Creado'),
        'operations' => $this->t('Operaciones'),
      ];

      $rows = [];
      foreach ($microsites as $microsite) {
        $row = [];
        $row['name'] = $microsite->name;
        $row['path'] = '/' . $microsite->path;
        $row['created'] = \Drupal::service('date.formatter')->format($microsite->created, 'short');
        
        $operations = [];
        $operations['view'] = [
          'title' => $this->t('Ver'),
          'url' => Url::fromUserInput('/' . $microsite->path),
        ];
        $operations['edit'] = [
          'title' => $this->t('Editar'),
          'url' => Url::fromRoute('react_drupal.microsite_edit', ['microsite' => $microsite->id]),
        ];
        $operations['delete'] = [
          'title' => $this->t('Eliminar'),
          'url' => Url::fromRoute('react_drupal.microsite_delete', ['microsite' => $microsite->id]),
        ];
        
        $row['operations'] = [
          'data' => [
            '#type' => 'operations',
            '#links' => $operations,
          ],
        ];
        
        $rows[] = $row;
      }

      $form['existing']['table'] = [
        '#type' => 'table',
        '#header' => $header,
        '#rows' => $rows,
        '#empty' => $this->t('No hay micrositios disponibles.'),
      ];
    }

    return $form;
  }

  /**
   * Verifica si ya existe un micrositio con el nombre máquina dado.
   *
   * @param string $machine_name
   *   El nombre máquina a verificar.
   *
   * @return bool
   *   TRUE si existe, FALSE en caso contrario.
   */
  public function micrositeExists($machine_name) {
    return $this->micrositeManager->micrositeExists($machine_name);
  }

  /**
   * Obtiene la lista de tipos de contenido disponibles.
   *
   * @return array
   *   Array de tipos de contenido en formato id => nombre.
   */
  protected function getContentTypes() {
    $content_types = [];
    $node_types = $this->entityTypeManager->getStorage('node_type')->loadMultiple();
    foreach ($node_types as $node_type) {
      $content_types[$node_type->id()] = $node_type->label();
    }
    return $content_types;
  }

  /**
   * Obtiene la lista de micrositios existentes.
   *
   * @return array
   *   Array de objetos con información de micrositios.
   */
  protected function getMicrosites() {
    return $this->micrositeManager->getAllMicrosites();
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    // Validar que la ruta del micrositio no esté ya en uso
    $path = $form_state->getValue('path');
    if ($this->pathExists($path)) {
      $form_state->setErrorByName('path', $this->t('Esta ruta ya está en uso. Por favor, elija otra.'));
    }

    // Ya no usamos validadores de Drupal, validamos manualmente
    
    // Verificar que se haya subido un archivo
    $file_upload = \Drupal::request()->files->get('files');
    if (empty($file_upload['zip_upload'])) {
      $form_state->setErrorByName('zip_upload', $this->t('Debe subir un archivo ZIP.'));
      return;
    }
    
    // Validar la extensión y tipo MIME manualmente
    $filename = $file_upload['zip_upload']->getClientOriginalName();
    $extension = pathinfo($filename, PATHINFO_EXTENSION);
    $mime_type = $file_upload['zip_upload']->getMimeType();
    
    if (strtolower($extension) !== 'zip') {
      $form_state->setErrorByName('zip_upload', $this->t('El archivo debe tener extensión .zip'));
    }
    
    // Verificar el tipo MIME (puede variar según el sistema)
    $valid_mime_types = ['application/zip', 'application/x-zip-compressed', 'application/x-zip', 'application/octet-stream'];
    
    // Si es application/octet-stream, verificamos la extensión con más detalle
    if ($mime_type === 'application/octet-stream') {
      // Si la extensión es zip, lo aceptamos aunque el MIME sea genérico
      if (strtolower($extension) === 'zip') {
        // Aceptamos el archivo
      } else {
        $form_state->setErrorByName('zip_upload', $this->t('El archivo debe tener extensión .zip'));
      }
    } 
    // Para otros tipos MIME, verificamos que estén en la lista de válidos
    elseif (!in_array($mime_type, $valid_mime_types)) {
      $form_state->setErrorByName('zip_upload', $this->t('El archivo debe ser un ZIP válido (tipo MIME inválido: @mime).', ['@mime' => $mime_type]));
    }
  }

  /**
   * Verifica si una ruta ya está en uso.
   *
   * @param string $path
   *   La ruta a verificar.
   *
   * @return bool
   *   TRUE si la ruta existe, FALSE en caso contrario.
   */
  protected function pathExists($path) {
    return $this->micrositeManager->pathExists($path);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Obtener valores del formulario
    $name = $form_state->getValue('name');
    $machine_name = $form_state->getValue('machine_name');
    $description = $form_state->getValue('description');
    $path = $form_state->getValue('path');
    $index_file = $form_state->getValue('index_file');
    $content_type = $form_state->getValue('content_type');
    $create_paragraph = $form_state->getValue('create_paragraph');
    
    // Procesar el archivo ZIP subido con el campo 'file'
    // No usamos validadores de Drupal porque dan problemas con este plugin
    
    // Obtener el archivo subido directamente desde la solicitud
    $file_upload = \Drupal::request()->files->get('files')['zip_upload'];
    
    if (!$file_upload) {
      $this->messenger->addError($this->t('No se pudo procesar el archivo subido.'));
      return;
    }
    
    // Crear un objeto File de Drupal manualmente
    $directory = 'public://react_microsites/';
    $this->fileSystem->prepareDirectory($directory, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);
    
    // Generar un nombre de archivo seguro
    $filename = $file_upload->getClientOriginalName();
    $destination = $directory . $filename;
    
    // Mover el archivo subido a la ubicación final
    try {
      // Usamos \Drupal::service('file.repository') en lugar de file_save_data
      $file = \Drupal::service('file.repository')->writeData(
        file_get_contents($file_upload->getRealPath()),
        $destination,
        FileSystemInterface::EXISTS_REPLACE
      );
      
      // Marcar el archivo como permanente
      $file->setPermanent();
      $file->save();
    }
    catch (\Exception $e) {
      $this->messenger->addError($this->t('Error al guardar el archivo: @error', ['@error' => $e->getMessage()]));
      return;
    }
    
    // Ahora $file contiene el archivo ZIP subido
    
    if ($file) {
      
      try {
        // Crear directorio para el micrositio
        $microsite_dir = 'public://react_microsites/' . $machine_name;
        $this->fileSystem->prepareDirectory($microsite_dir, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);

        // Extraer el ZIP
        $zip_path = $this->fileSystem->realpath($file->getFileUri());
        $extract_path = $this->fileSystem->realpath($microsite_dir);
        
        // Usar la clase ZipArchive para extraer el archivo
        $zip = new \ZipArchive();
        if ($zip->open($zip_path) === TRUE) {
          // Extraer todo el contenido del ZIP
          $zip->extractTo($extract_path);
          
          // Verificar si hay una carpeta dist en el ZIP
          $has_dist_folder = file_exists($extract_path . '/dist');
          
          // Si existe la carpeta dist, actualizamos la ruta al index_file
          if ($has_dist_folder && is_dir($extract_path . '/dist')) {
            $this->messenger->addStatus($this->t('Se detectó una carpeta dist en el ZIP. Usando su contenido como raíz del micrositio.'));
            
            // Si el index_file no incluye la ruta dist/, la añadimos
            if (strpos($index_file, 'dist/') !== 0) {
              $index_file = 'dist/' . $index_file;
            }
          }
          
          $zip->close();
          
          // Guardar información del micrositio
          $microsite_id = $this->saveMicrositeInfo([
            'name' => $name,
            'machine_name' => $machine_name,
            'description' => $description,
            'path' => $path,
            'directory' => $microsite_dir,
            'index_file' => $index_file, // Ya actualizado si existe carpeta dist
            'content_type' => $content_type,
            'created' => time(),
            'updated' => time(),
          ]);
          
          if (!$microsite_id) {
            $this->messenger->addError($this->t('Error al guardar la información del micrositio.'));
            return;
          }
          
          // Crear tipo de párrafo si se solicitó
          if ($create_paragraph) {
            $paragraph_type = $this->createParagraphType($machine_name, $name, $description);
            if (!$paragraph_type) {
              $this->messenger->addWarning($this->t('No se pudo crear el tipo de párrafo para el micrositio.'));
            } else {
              $this->messenger->addStatus($this->t('Tipo de párrafo "@type" creado correctamente.', ['@type' => $paragraph_type]));
            }
          }
          
          $this->messenger->addStatus($this->t('Micrositio "@name" creado exitosamente.', ['@name' => $name]));
        }
        else {
          $this->messenger->addError($this->t('No se pudo abrir el archivo ZIP.'));
        }
      }
      catch (FileException $e) {
        $this->messenger->addError($this->t('Error al procesar el archivo: @error', ['@error' => $e->getMessage()]));
      }
    }
  }

  /**
   * Guarda la información del micrositio.
   *
   * @param array $info
   *   Información del micrositio.
   * 
   * @return int|bool
   *   ID del micrositio creado o FALSE si hubo un error.
   */
  protected function saveMicrositeInfo(array $info) {
    return $this->micrositeManager->createMicrosite($info);
  }

  /**
   * Crea un tipo de párrafo para el micrositio.
   *
   * @param string $machine_name
   *   Nombre máquina del micrositio.
   * @param string $name
   *   Nombre del micrositio.
   * @param string $description
   *   Descripción del micrositio.
   * 
   * @return string|bool
   *   ID del tipo de párrafo creado o FALSE si hubo un error.
   */
  protected function createParagraphType($machine_name, $name, $description) {
    return $this->micrositeManager->createParagraphType($machine_name, $name, $description);
  }
}
