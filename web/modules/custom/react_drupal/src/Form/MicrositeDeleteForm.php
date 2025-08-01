<?php

namespace Drupal\react_drupal\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Url;
use Drupal\react_drupal\Service\MicrositeManager;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Formulario de confirmación para eliminar micrositios React.
 */
class MicrositeDeleteForm extends ConfirmFormBase {

  /**
   * El servicio microsite_manager.
   *
   * @var \Drupal\react_drupal\Service\MicrositeManager
   */
  protected $micrositeManager;

  /**
   * El servicio messenger.
   *
   * @var \Drupal\Core\Messenger\MessengerInterface
   */
  protected $messenger;

  /**
   * El ID del micrositio a eliminar.
   *
   * @var int
   */
  protected $micrositeId;

  /**
   * Los datos del micrositio a eliminar.
   *
   * @var object
   */
  protected $micrositeData;

  /**
   * Constructor para MicrositeDeleteForm.
   *
   * @param \Drupal\react_drupal\Service\MicrositeManager $microsite_manager
   *   El servicio microsite_manager.
   * @param \Drupal\Core\Messenger\MessengerInterface $messenger
   *   El servicio messenger.
   */
  public function __construct(
    MicrositeManager $microsite_manager,
    MessengerInterface $messenger
  ) {
    $this->micrositeManager = $microsite_manager;
    $this->messenger = $messenger;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('react_drupal.microsite_manager'),
      $container->get('messenger')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'react_drupal_microsite_delete_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $microsite = NULL) {
    $this->micrositeId = $microsite;
    $this->micrositeData = $this->micrositeManager->getMicrosite($microsite);
    
    if (!$this->micrositeData) {
      $this->messenger->addError($this->t('Micrositio no encontrado.'));
      return $this->redirect('react_drupal.microsites');
    }
    
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion() {
    return $this->t('¿Está seguro de que desea eliminar el micrositio "@name"?', [
      '@name' => $this->micrositeData->name,
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription() {
    return $this->t('Esta acción eliminará permanentemente el micrositio y todos sus archivos. Esta acción no se puede deshacer.');
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl() {
    return new Url('react_drupal.microsites');
  }

  /**
   * {@inheritdoc}
   */
  public function getConfirmText() {
    return $this->t('Eliminar');
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    if ($this->micrositeManager->deleteMicrosite($this->micrositeId)) {
      $this->messenger->addStatus($this->t('El micrositio "@name" ha sido eliminado.', [
        '@name' => $this->micrositeData->name,
      ]));
    }
    else {
      $this->messenger->addError($this->t('Error al eliminar el micrositio.'));
    }
    
    $form_state->setRedirect('react_drupal.microsites');
  }

}
