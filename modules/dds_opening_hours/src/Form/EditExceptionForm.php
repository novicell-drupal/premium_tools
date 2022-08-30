<?php

namespace Drupal\dds_opening_hours\Form;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\dds_opening_hours\OpeningHours;
use Drupal\dds_opening_hours\OpeningHoursStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;

class EditExceptionForm extends FormBase {

  /**
   * @var OpeningHoursStorage
   */
  protected $storage;

  /**
   * @var OpeningHours
   */
  protected $openingHours;

  public function __construct(OpeningHours $openingHours, OpeningHoursStorage $storage) {
    $this->openingHours = $openingHours;
    $this->storage = $storage;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('opening_hours'),
      $container->get('opening_hours.storage')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'opening_hours_edit_exception';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $id = 0, $date = 'add') {
    if ($date == 'add') {
      $timestamp = strtotime('today');
      $exception = [
        'id' => $id,
        'timestamp' => $timestamp,
        'active' => 0,
        'open' => 0,
        'close' => 3600
      ];
    } else {
      $timestamp = strtotime($date);
      $exception = $this->storage->loadException($id, $timestamp);
    }

    $form = [
      'id' => [
        '#type' => 'hidden',
        '#value' => $id
      ]
    ];

    $form['new'] = [
      '#type' => 'hidden',
      '#value' => ($date == 'add')
    ];

    $form['timestamp'] = [
      '#type' => 'date',
      '#title' => $this->t('Date'),
      '#description' => $this->t('Date at which the exception occurs.'),
      '#default_value' => !empty($exception['timestamp'])? date('Y-m-d', $exception['timestamp']) : ''
    ];
    if ($date != 'add') {
      $form['timestamp']['#disabled'] = TRUE;
    }

    $form['active'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Open for business'),
      '#default_value' => !empty($exception['active'])
    ];

    $form['open'] = [
      '#type' => 'datetime',
      '#title' => $this->t('Opens'),
      '#date_date_format' => 'Y-m-d',
      '#date_time_format' => 'H:i',
      '#date_date_element' => 'none',
      '#date_time_element' => 'text',
      '#element_validate' => [],
      '#default_value' => new DrupalDateTime(
        $this->openingHours->IntToTime($exception['open'])
      )
    ];

    $form['close'] = [
      '#type' => 'datetime',
      '#title' => $this->t('Closes'),
      '#date_date_format' => 'Y-m-d',
      '#date_time_format' => 'H:i',
      '#date_date_element' => 'none',
      '#date_time_element' => 'text',
      '#element_validate' => [],
      '#default_value' => new DrupalDateTime(
        $this->openingHours->IntToTime($exception['close'])
      )
    ];

    $form['comment'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Comment'),
      '#default_value' => $exception['comment'] ?? ''
    ];

    $form['actions'] = [
      '#type' => 'actions'
    ];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save'),
      '#button_type' => 'primary'
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $values = $form_state->getValues();
    $id = intval($values['id']);
    $timestamp = strtotime($values['timestamp']);
    $new = $values['new'];
    if (!$new) {
      $exception = $this->storage->loadException($id, $timestamp);
    } else {
      $exception = [
        'id' => $id,
        'timestamp' => $timestamp
      ];
    }
    $exception['active'] = intval($values['active']);
    $exception['open'] = $this->openingHours->TimeToInt($values['open']['time']);
    $exception['close'] = $this->openingHours->TimeToInt($values['close']['time']);
    $exception['comment'] = $values['comment'];

    if ($new) {
      $this->storage->addException($exception);
    } else {
      $this->storage->saveException($exception);
    }
    Cache::invalidateTags(['opening_hours:' . $id]);

    $form_state->setRedirect('opening_hours.schedule.edit', ['id' => $id]);
  }

}
