<?php

namespace Drupal\dds_opening_hours\Form;

use Drupal\Core\Datetime\DateFormatter;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\dds_opening_hours\OpeningHours;
use Drupal\dds_opening_hours\OpeningHoursStorage;
use Drupal\user\Entity\User;
use Symfony\Component\DependencyInjection\ContainerInterface;

class SchedulesForm extends FormBase {

  /**
   * @var OpeningHoursStorage
   */
  protected $storage;

  /**
   * @var OpeningHours
   */
  protected $openingHours;

  /**
   * @var DateFormatter
   */
  protected $dateFormatter;

  public function __construct(OpeningHours $openingHours, OpeningHoursStorage $storage, DateFormatter $dateFormatter) {
    $this->openingHours = $openingHours;
    $this->storage = $storage;
    $this->dateFormatter = $dateFormatter;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('opening_hours'),
      $container->get('opening_hours.storage'),
      $container->get('date.formatter')
    );
  }

  public function getFormId() {
    return 'opening_hours_schedules';
  }

  public function buildForm(array $form, FormStateInterface $form_state) {
    $form = [];

    $schedules = $this->storage->loadAll();

    $headers = [
      $this->t('Name'),
      $this->t('Status'),
      //$this->t('Owner'),
      $this->t('Operations'),
    ];
    $form['schedules'] = array(
      '#type' => 'table',
      '#header' => $headers,
      '#empty' => $this->t('There are currently no schedules.'),
      // TableSelect: Injects a first column containing the selection widget into
      // each table row.
      // Note that you also need to set #tableselect on each form submit button
      // that relies on non-empty selection values (see below).
      '#tableselect' => FALSE,
    );

    foreach ($schedules as $id => $schedule) {
      $user = User::load($schedule['owner']);
      $form['schedules'][$id] = [
        'name' => [
          '#type' => 'link',
          '#title' => $schedule['name'],
          '#url' => Url::fromRoute('opening_hours.schedule.edit', ['id' => $schedule['id']]),
        ],
        'status' => [
          '#markup' => ($schedule['default'] == 1) ? $this->t('Default') : ''
        ],
        /*'owner' => [
          '#markup' => $user->label()
        ],*/
        'operations' => [
          '#type' => 'operations',
          '#links' => [
            'edit' => [
              'title' => $this->t('Edit'),
              'url' => Url::fromRoute('opening_hours.schedule.edit', ['id' => $schedule['id']]),
            ],
            'preview' => [
              'title' => $this->t('Preview'),
              'url' => Url::fromRoute('opening_hours.schedule.preview', ['id' => $schedule['id']]),
            ],
            'clone' => [
              'title' => $this->t('Clone'),
              'url' => Url::fromRoute('opening_hours.schedule.clone', ['id' => $schedule['id']]),
            ],
            'default' => [
              'title' => $this->t('Set as default'),
              'url' => Url::fromRoute('opening_hours.schedule.default', ['id' => $schedule['id']]),
            ],
            'delete' => [
              'title' => $this->t('Delete'),
              'url' => Url::fromRoute('opening_hours.schedule.delete', ['id' => $schedule['id']]),
            ]
          ]
        ]
      ];
    }

    return $form;
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
  }

}
