<?php

namespace Drupal\dds_opening_hours\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\dds_opening_hours\OpeningHoursStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;

class CloneScheduleForm extends FormBase {

  /**
   * @var OpeningHoursStorage
   */
  protected $storage;

  public function __construct(OpeningHoursStorage $storage) {
    $this->storage = $storage;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static($container->get('opening_hours.storage'));
  }

  public function getFormId() {
    return 'opening_hours_clone_schedule';
  }

  public function buildForm(array $form, FormStateInterface $form_state, $id = 0) {
    $form = [
      'id' => [
        '#type' => 'hidden',
        '#value' => $id
      ]
    ];

    $form['name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Name'),
      '#description' => $this->t('Name of the new schedule'),
      '#required' => TRUE
    ];

    $form['actions'] = [
      '#type' => 'actions'
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Clone schedule'),
      '#button_type' => 'primary'
    ];

    return $form;
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
    $values = $form_state->getValues();
    $id = intval($values['id']);
    $schedule = $this->storage->load($id);
    $exceptions = $this->storage->loadExceptions($schedule['id']);

    $id = $this->storage->addSchedule($form_state->getValue('name'), \Drupal::currentUser()->id());
    if (is_int($id)) {
      $schedule['id'] = $id;
      $schedule['name'] = $form_state->getValue('name');
      $schedule['default'] = 0;
      $this->storage->saveSchedule($schedule);

      foreach ($exceptions as $exception) {
        $exception['id'] = $id;
        $this->storage->addException($exception);
      }

      $form_state->setRedirect('opening_hours.schedule.edit', ['id' => $id]);
    } else {
      \Drupal::messenger()->addError($this->t('An error has occurred.'));
    }
  }

}
