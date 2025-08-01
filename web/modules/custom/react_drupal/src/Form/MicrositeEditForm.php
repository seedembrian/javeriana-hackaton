<?php

namespace Drupal\react_drupal\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\react_drupal\Service\MicrositeManager;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Url;

/**
 * Formulario para editar micrositios React.
 */
class MicrositeEditForm extends FormBase {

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
   * Constructor para MicrositeEditForm.
   *
   * @param \Drupal\react_drupal\Service\MicrositeManager $microsite_manager
   *   El servicio microsite_manager.
   * @param \Drupal\Core\File\FileSystemInterface $file_system
   *   El servicio file_system.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   El servicio entity_type.manager.
   * @param \Drupal\Core\Messenger\MessengerInterface $messenger
   *   El servicio messenger.
   */
  public function __construct(
    MicrositeManager $microsite_manager,
    FileSystemInterface $file_system,
    EntityTypeManagerInterface $entity_type_manager,
    MessengerInterface $messenger
  ) {
    $this->micrositeManager = $microsite_manager;
    $this->fileSystem = $file_system;
    $this->entityTypeManager = $entity_type_manager;
    $this->messenger = $messenger;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('react_drupal.microsite_manager'),
      $container->get('file_system'),
      $container->get('entity_type.manager'),
      $container->get('messenger')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'react_drupal_microsite_edit_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $microsite = NULL) {
    // Obtener información del micrositio
    $microsite_data = $this->micrositeManager->getMicrosite($microsite);
    
    if (!$microsite_data) {
      $this->messenger->addError($this->t('Micrositio no encontrado.'));
      return $this->redirect('react_drupal.microsites');
    }
    
    // Almacenar ID del micrositio para usar en submitForm
    $form_state->set('microsite_id', $microsite_data->id);
    
    // Añadir CSS y JS para el formulario
    $form['#attached']['library'][] = 'react_drupal/microsites';
    
    // Contenedor para mensajes AJAX
    $form['messages_container'] = [
      '#type' => 'container',
      '#attributes' => [
        'id' => 'microsites-messages',
      ],
    ];
    
    // Información del micrositio
    $form['info'] = [
      '#type' => 'details',
      '#title' => $this->t('Información del micrositio'),
      '#open' => TRUE,
    ];
    
    $form['info']['name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Nombre'),
      '#description' => $this->t('Nombre descriptivo del micrositio.'),
      '#default_value' => $microsite_data->name,
      '#required' => TRUE,
    ];
    
    $form['info']['machine_name'] = [
      '#type' => 'machine_name',
      '#title' => $this->t('Nombre máquina'),
      '#description' => $this->t('Identificador único del micrositio.'),
      '#default_value' => $microsite_data->machine_name,
      '#disabled' => TRUE,
    ];
    
    $form['info']['description'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Descripción'),
      '#description' => $this->t('Breve descripción del micrositio.'),
      '#default_value' => $microsite_data->description,
    ];
    
    $form['info']['path'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Ruta'),
      '#description' => $this->t('Ruta donde se accede al micrositio.'),
      '#default_value' => $microsite_data->path,
      '#required' => TRUE,
      '#field_prefix' => '/',
    ];
    
    $form['info']['index_file'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Archivo de entrada'),
      '#description' => $this->t('Ruta al archivo principal dentro de la carpeta dist.'),
      '#default_value' => $microsite_data->index_file,
      '#required' => TRUE,
    ];
    
    // Opciones para actualizar archivos
    $form['files'] = [
      '#type' => 'details',
      '#title' => $this->t('Actualizar archivos'),
      '#open' => TRUE,
    ];
    
    $form['files']['update_files'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Actualizar archivos del micrositio'),
      '#description' => $this->t('Marque esta opción si desea subir una nueva versión de los archivos del micrositio.'),
      '#default_value' => FALSE,
    ];
    
    $form['files']['zip_upload'] = [
      '#type' => 'managed_file',
      '#title' => $this->t('Archivo ZIP del proyecto React (carpeta dist)'),
      '#description' => $this->t('Suba un archivo ZIP que contenga la carpeta dist de su proyecto React compilado.'),
      '#upload_location' => 'public://react_microsites/',
      '#upload_validators' => [
        'file_validate_extensions' => ['zip'],
      ],
      '#states' => [
        'visible' => [
          ':input[name="update_files"]' => ['checked' => TRUE],
        ],
        'required' => [
          ':input[name="update_files"]' => ['checked' => TRUE],
        ],
      ],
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
      '#default_value' => $microsite_data->content_type,
    ];
    
    // Previsualización del micrositio
    $form['preview'] = [
      '#type' => 'details',
      '#title' => $this->t('Previsualización'),
      '#open' => TRUE,
    ];
    
    $form['preview']['iframe'] = [
      '#type' => 'html_tag',
      '#tag' => 'iframe',
      '#attributes' => [
        'src' => '/' . $microsite_data->path,
        'width' => '100%',
        'height' => '600px',
        'frameborder' => '0',
        'class' => ['microsite-preview-iframe'],
        'title' => $microsite_data->name,
      ],
    ];
    
    // Botones de acción
    $form['actions'] = [
      '#type' => 'actions',
    ];
    
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Guardar cambios'),
      '#button_type' => 'primary',
    ];
    
    $form['actions']['cancel'] = [
      '#type' => 'link',
      '#title' => $this->t('Cancelar'),
      '#url' => Url::fromRoute('react_drupal.microsites'),
      '#attributes' => ['class' => ['button']],
    ];
    
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $microsite_id = $form_state->get('microsite_id');
    $path = $form_state->getValue('path');
    
    // Validar que la ruta no esté en uso por otro micrositio
    if ($this->micrositeManager->pathExists($path, $microsite_id)) {
      $form_state->setErrorByName('path', $this->t('Esta ruta ya está en uso por otro micrositio. Por favor, elija otra.'));
    }
    
    // Validar archivo ZIP si se va a actualizar
    if ($form_state->getValue('update_files')) {
      $zip_file = $form_state->getValue('zip_upload');
      if (empty($zip_file)) {
        $form_state->setErrorByName('zip_upload', $this->t('Debe subir un archivo ZIP para actualizar los archivos del micrositio.'));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $microsite_id = $form_state->get('microsite_id');
    $microsite_data = $this->micrositeManager->getMicrosite($microsite_id);
    
    if (!$microsite_data) {
      $this->messenger->addError($this->t('Micrositio no encontrado.'));
      $form_state->setRedirect('react_drupal.microsites');
      return;
    }
    
    // Preparar datos para actualizar
    $update_data = [
      'name' => $form_state->getValue('name'),
      'description' => $form_state->getValue('description'),
      'path' => $form_state->getValue('path'),
      'index_file' => $form_state->getValue('index_file'),
      'content_type' => $form_state->getValue('content_type'),
      'updated' => time(),
    ];
    
    // Procesar archivo ZIP si se va a actualizar
    if ($form_state->getValue('update_files')) {
      $zip_file = $form_state->getValue('zip_upload');
      if (!empty($zip_file)) {
        $file = $this->entityTypeManager->getStorage('file')->load($zip_file[0]);
        if ($file) {
          try {
            // Limpiar directorio existente
            $this->fileSystem->deleteRecursive($microsite_data->directory);
            
            // Crear directorio para el micrositio
            $this->fileSystem->prepareDirectory($microsite_data->directory, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);
            
            // Extraer el ZIP
            $zip_path = $this->fileSystem->realpath($file->getFileUri());
            $extract_path = $this->fileSystem->realpath($microsite_data->directory);
            
            // Usar la clase ZipArchive para extraer el archivo
            $zip = new \ZipArchive();
            if ($zip->open($zip_path) === TRUE) {
              $zip->extractTo($extract_path);
              $zip->close();
              $this->messenger->addStatus($this->t('Archivos del micrositio actualizados correctamente.'));
            }
            else {
              $this->messenger->addError($this->t('No se pudo abrir el archivo ZIP.'));
            }
          }
          catch (\Exception $e) {
            $this->messenger->addError($this->t('Error al procesar el archivo: @error', ['@error' => $e->getMessage()]));
          }
        }
      }
    }
    
    // Actualizar micrositio
    if ($this->micrositeManager->updateMicrosite($microsite_id, $update_data)) {
      $this->messenger->addStatus($this->t('Micrositio "@name" actualizado correctamente.', ['@name' => $update_data['name']]));
    }
    else {
      $this->messenger->addError($this->t('Error al actualizar el micrositio.'));
    }
    
    $form_state->setRedirect('react_drupal.microsites');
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

}
