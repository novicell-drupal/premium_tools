<?php

namespace Drupal\dds_opening_hours\Controller;

use Drupal\Core\Datetime\DateFormatter;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\dds_opening_hours\OpeningHours;
use Drupal\dds_opening_hours\OpeningHoursStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;

class OpeningHoursController implements ContainerInjectionInterface {

  use StringTranslationTrait;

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

  public function preview($id, $date = 'monday') {
    $timestamp = strtotime($date);
    $schedule = $this->storage->load($id);

    $build = [];

    $build['table'] = [
      '#type' => 'table'
    ];

    $sunday = $this->openingHours->formatDate(strtotime('sunday', $timestamp));
    $build['table']['dates'] = [
      'prev' => [],
      'week' => [
        '#markup' => $this->openingHours->formatDate($timestamp) . ' - ' . $sunday
      ],
      'next' => []
    ];

    $build['table']['schedule'] = [
      'prev' => [],
      'week' => $this->openingHours->viewWeek($id, $date),
      'next' => []
    ];

    $prev = $this->dateFormatter->format(strtotime('-1 week', $timestamp), 'html_date');
    $next = $this->dateFormatter->format(strtotime('+1 week', $timestamp), 'html_date');
    $build['table']['links'] = [
      'prev' => [
        'link' => [
          '#type' => 'link',
          '#title' => $this->t('Previous week'),
          '#attributes' => ['class' => ['button']],
          '#url' => Url::fromRoute('opening_hours.schedule.preview', ['id' => $schedule['id'], 'date' => $prev])
        ]
      ],
      'week' => [],
      'next' => [
        '#wrapper_attributes' => [
          'class' => ['align-right'],
        ],
        'link' => [
          '#type' => 'link',
          '#title' => $this->t('Next week'),
          '#attributes' => ['class' => ['button']],
          '#url' => Url::fromRoute('opening_hours.schedule.preview', ['id' => $schedule['id'], 'date' => $next])
        ]
      ]
    ];

    return $build;
  }

  public function makeDefault($id) {
    $this->storage->setAllToNotDefault();

    $schedule = $this->storage->load($id);
    $schedule['default'] = 1;
    $this->storage->saveSchedule($schedule);

    return new RedirectResponse(Url::fromRoute('opening_hours.schedules')->toString());
  }
}
