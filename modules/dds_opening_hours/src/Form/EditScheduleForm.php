<?php

namespace Drupal\dds_opening_hours\Form;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Datetime\DateFormatter;
use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\dds_opening_hours\OpeningHours;
use Drupal\dds_opening_hours\OpeningHoursStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;

class EditScheduleForm extends FormBase {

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

  /**
   * @inheritDoc
   */
  public function getFormId() {
    return 'opening_hours_edit_schedule';
  }

  /**
   * @inheritDoc
   */
  public function buildForm(array $form, FormStateInterface $form_state, $id = 0) {
    $schedule = $this->storage->load($id);

    $form = [
      'id' => [
        '#type' => 'hidden',
        '#value' => $id
      ]
    ];

    $form['name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Name'),
      '#description' => $this->t('Name of the schedule'),
      '#default_value' => $schedule['name'],
      '#required' => TRUE
    ];

    $form['times_title'] = array(
      '#type' => 'item',
      '#title' => $this->t('Opening hours'),
      '#description' => $this->t('These are the opening hours for every day of the week, unless there is exception on that date.')
    );

    $states = $this->openingHours->getStates();
    $headers = [''];
    foreach ($this->openingHours->getWeekdays() as $id => $time) {
      $headers[] = $time;
    }

    $form['times'] = array(
      '#type' => 'table',
      '#header' => $headers,
      '#empty' => t('There are no texts yet.'),
      // TableSelect: Injects a first column containing the selection widget into
      // each table row.
      // Note that you also need to set #tableselect on each form submit button
      // that relies on non-empty selection values (see below).
      '#tableselect' => FALSE,
    );

    foreach ($states as $state => $state_name) {
      $form['times'][$state]['name'] = [
        '#markup' => $state_name
      ];
      foreach ($this->openingHours->getWeekdays() as $id => $weekday) {
        $key = $id . '_' . $state;
        if ($state == 'active') {
          $form['times'][$state][$id] = [
            '#type' => 'checkbox',
            '#default_value' => $schedule[$key] == 1
          ];
        } else {
          $form['times'][$state][$id] = [
            '#type' => 'datetime',
            '#date_date_format' => 'Y-m-d',
            '#date_time_format' => 'H:i',
            '#date_date_element' => 'none',
            '#date_time_element' => 'text',
            '#element_validate' => [],
            '#default_value' => new DrupalDateTime(
              $this->openingHours->IntToTime($schedule[$key])
            )
          ];
        }
      }
    };

    $exceptions = $this->storage->loadFutureExceptions($schedule['id']);

    $form['exceptions_title'] = [
      '#type' => 'item',
      '#title' => $this->t('Exceptions'),
      '#description' => $this->t('This is a list of dates where the default opening hours of that weekday must be overwritten with another set of opening hours.')
    ];

    $exceptions_headers = [
      $this->t('Date'),
      $this->t('Opening hours'),
      $this->t('Comment'),
      $this->t('Operations'),
    ];
    $form['exceptions'] = array(
      '#type' => 'table',
      '#header' => $exceptions_headers,
      '#empty' => $this->t('There are currently no exceptions to the schedule.'),
      // TableSelect: Injects a first column containing the selection widget into
      // each table row.
      // Note that you also need to set #tableselect on each form submit button
      // that relies on non-empty selection values (see below).
      '#tableselect' => FALSE,
    );

    foreach ($exceptions as $index => $exception) {
      $form['exceptions'][$index] = [
        'timestamp' => [
          '#type' => 'markup',
          '#markup' => $this->openingHours->formatDate($exception['timestamp'])
        ],
        'time' => [
          '#type' => 'markup',
          '#markup' => $this->openingHours->formatOpeningHours($exception['active'], $exception['open'], $exception['close'])
        ],
        'comment' => [
          '#type' => 'markup',
          '#markup' => $exception['comment']
        ],
        'operations' => [
          '#type' => 'operations',
          '#links' => [
            'edit' => [
              'title' => $this->t('Edit'),
              'url' => Url::fromRoute('opening_hours.exception.edit', ['id' => $schedule['id'], 'date' => $this->dateFormatter->format($exception['timestamp'], 'html_date')]),
            ],
            'remove' => [
              'title' => $this->t('Delete'),
              'url' => Url::fromRoute('opening_hours.exception.delete', ['id' => $schedule['id'], 'date' => $this->dateFormatter->format($exception['timestamp'], 'html_date')]),
            ]
          ]
        ]
      ];
    }

    $form['exceptions'][] =[
      'timestamp' => [
        '#type' => 'submit',
        '#value' => $this->t('Add exception'),
        '#submit' => ['::addException']
      ],
      'time' => [],
      'operations' => [],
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
   * @inheritDoc
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $values = $form_state->getValues();
    $id = intval($values['id']);
    $schedule = $this->storage->load($id);

    $schedule['name'] = $values['name'];
    foreach ($this->openingHours->getStates() as $state => $state_title) {
      foreach ($this->openingHours->getWeekdays() as $weekday => $weekday_title) {
        $key = $weekday . '_' . $state;
        $value = $values['times'][$state][$weekday];
        if (isset($value['time'])) {
          $value = $value['time'];
          $schedule[$key] = $this->openingHours->TimeToInt($value);
        } else {
          $schedule[$key] = intval($value);
        }
      }
    }
    $this->storage->saveSchedule($schedule);
    $this->messenger()->addStatus($this->t('The schedule %schedule has been saved.', ['%schedule' => $schedule['name']]));
    Cache::invalidateTags(['opening_hours:' . $id]);
    $form_state->setRedirect('opening_hours.schedules');
  }

  public function addException(array &$form, FormStateInterface $form_state) {
    $values = $form_state->getValues();
    $id = intval($values['id']);
    $form_state->setRedirect('opening_hours.exception.edit', ['id' => $id, 'date' => 'add']);
  }

}
