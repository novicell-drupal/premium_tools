<?php

namespace Drupal\dds_opening_hours\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\dds_opening_hours\OpeningHoursStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;

class AddScheduleForm extends FormBase {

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
    return 'opening_hours_add_schedule';
  }

  public function buildForm(array $form, FormStateInterface $form_state) {
    $form = [];

    $form['name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Name'),
      '#description' => $this->t('Name of the schedule'),
      '#required' => TRUE
    ];

    $form['actions'] = [
      '#type' => 'actions'
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Add schedule'),
      '#button_type' => 'primary'
    ];

    return $form;
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
    $id = $this->storage->addSchedule($form_state->getValue('name'), \Drupal::currentUser()->id());
    if (is_int($id)) {
      $form_state->setRedirect('opening_hours.schedule.edit', ['id' => $id]);
    } else {
      \Drupal::messenger()->addError($this->t('An error has occurred.'));
    }
  }

}
