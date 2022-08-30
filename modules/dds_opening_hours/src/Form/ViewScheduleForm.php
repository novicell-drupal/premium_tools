<?php
namespace Drupal\dds_opening_hours\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\dds_opening_hours\OpeningHours;
use Symfony\Component\DependencyInjection\ContainerInterface;

class ViewScheduleForm extends FormBase
{
  protected $schedule = -1;
  protected $date = 'now';
  protected $timestamp = 0;

  /**
   * @var OpeningHours
   */
  protected $openingHours;

  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('opening_hours')
    );
  }

  public function __construct(OpeningHours $openingHours) {
    $this->openingHours    = $openingHours;
    $this->timestamp = strtotime('monday this week', strtotime($this->date));
  }

  /**
   * @param $schedule
   * @return self
   */
  public function setSchedule($schedule) {
    $this->schedule = $schedule;
    return $this;
  }

  /**
   * @param $date
   * @return self
   */
  public function setDate($date) {
    $this->date = $date;
    $this->timestamp = strtotime('monday this week', strtotime($this->date));
    return $this;
  }

  public function getFormId()
  {
    return 'dds_opening_hours_view_schedule_' . $this->schedule;
  }

  public function buildForm(array $form, FormStateInterface $form_state)
  {
    $form = [
      '#tree' => TRUE
    ];
    $form_state->setCached(FALSE);

    $form['name'] = [
      '#markup' => '<h2 class="openning-time-box__title">' . $this->openingHours->getScheduleName($this->schedule) . '</h2>'
    ];

    $form['wrapper'] = [
      '#type' => 'container',
      '#attributes' => [
        'id' => 'js-week-' . $this->schedule
      ]
    ];
    $form['wrapper']['interval'] = [
      '#markup' => '<div class="openning-time-box__interval-wrapper">' . $this->openingHours->formatDate($this->timestamp) . ' - ' . strtolower($this->openingHours->formatDate(strtotime('sunday this week', $this->timestamp))) . '</div>'
    ];

    $form['wrapper']['week'] = $this->openingHours->viewWeek($this->schedule, date('Y-m-d', $this->timestamp));

    $form['previous'] = [
      '#type'   => 'submit',
      '#name'   => 'view_schedule_previous_submit',
      '#value'  => $this->t('Previous'),
      '#submit' => ['::previousWeek'],
      '#limit_validation_errors' => [],
      '#ajax' => [
        'callback'  => '::ajaxCallback',
        'event'     => 'click',
        'wrapper'   => 'js-week-' . $this->schedule,
        'progress'  => [
          'type'    => 'none',
        ],
      ],
    ];

    $form['next'] = [
      '#type'   => 'submit',
      '#name'   => 'view_schedule_next_submit',
      '#value'  => $this->t('Next'),
      '#submit' => ['::nextWeek'],
      '#limit_validation_errors' => [],
      '#ajax' => [
        'callback'  => '::ajaxCallback',
        'event'     => 'click',
        'wrapper'   => 'js-week-' . $this->schedule,
        'progress'  => [
          'type'    => 'none',
        ],
      ],
    ];

    return $form;
  }

  public function previousWeek(array &$form, FormStateInterface $form_state) {
    $this->timestamp = strtotime('-1 week', $this->timestamp);
    $form_state->setRebuild();
  }

  public function nextWeek(array &$form, FormStateInterface $form_state) {
    $this->timestamp = strtotime('+1 week', $this->timestamp);
    $form_state->setRebuild();
  }

  public function ajaxCallback(array $form, FormStateInterface $form_state) {
    return $form['wrapper'];
  }

  public function submitForm(array &$form, FormStateInterface $form_state)
  {
    $form_state->setRebuild();
  }
}
