<?php
namespace Drupal\dds_opening_hours;

use Drupal\Core\Datetime\DateFormatter;
use Drupal\Core\StringTranslation\StringTranslationTrait;

class OpeningHours {

  use StringTranslationTrait;

  /**
   * @var OpeningHoursStorage
   */
  protected $storage;

  /**
   * @var DateFormatter
   */
  protected $dateFormatter;

  public function __construct(OpeningHoursStorage $storage, DateFormatter $dateFormatter) {
    $this->storage = $storage;
    $this->dateFormatter = $dateFormatter;
  }

  /**
   * @param int $id
   * @param string $date
   *
   * @return array
   */
  public function viewWeek($id, $date = 'now') {
    return [
      '#theme' => 'opening_hours_week',
      '#schedule' => $id,
      '#date' => $date
    ];
  }

  /**
   * @param $id
   * @param string $date
   * @param bool $useName
   *
   * @return array Render array
   */
  public function viewDate($id, $date = 'today', $useName = FALSE) {
    $timestamp = strtotime($date);
    $opening_hours = $this->getDate($id, $timestamp);
    if ($useName) {
      if ($opening_hours['active'] == 0) {
        $result = $this->getScheduleName($id) . ' ' . $this->t('Closed');
      } else {
        $result = $this->getScheduleName($id) . ' ' . $this->formatOpeningHours(true, $opening_hours['open'], $opening_hours['close'], $opening_hours['comment']);
      }
    } else {
      if ($opening_hours['active'] == 0) {
        $result = $this->t('Closed');
      } else {
        $result = $this->t('Open today @time', ['@time' => $this->formatOpeningHours(true, $opening_hours['open'], $opening_hours['close'], $opening_hours['comment'])]);
      }
    }
    $render = ['#markup' => $result];
    $render['#cache']['tags'][] = 'opening_hours';
    if ($id === -1 || $id === '-1') {
      $render['#cache']['tags'][] = 'opening_hours:' . $this->storage->getDefaultSchedule();
    } else {
      $render['#cache']['tags'][] = 'opening_hours:' . $id;
    }
    return $render;
  }

  /**
   * @param $id
   * @return string
   */
  public function getScheduleName($id) {
    $schedule = $this->storage->load($id);
    return $schedule['name'];
  }

  /**
   * @param $id
   * @param $timestamp
   *
   * @return array
   */
  public function getDate($id, $timestamp) {
    $exception = $this->storage->loadException($id, $timestamp);
    if (empty($exception)) {
      $schedule = $this->storage->load($id);
      $weekday = $this->getDayOfTheWeek($timestamp);
      $result = [
        'active' => $schedule[$weekday . '_active'],
        'open' => $schedule[$weekday . '_open'],
        'close' => $schedule[$weekday . '_close'],
        'comment' => ''
      ];
    } else {
      $result = $exception;
      unset($result['id']);
      unset($result['timestamp']);
    }
    return $result;
  }

  public function getDayOfTheWeek($timestamp) {
    static $weekdays = [];

    if (empty($weekdays)) {
      foreach ($this->getWeekdays() as $weekday => $title) {
        $weekdays[] = $weekday;
      }
    }

    $n = intval(date('N', $timestamp)) - 1;
    return $weekdays[$n];
  }

  /**
   * @return array
   */
  public function getStates() {
    return [
      'active' => $this->t('Open for business'),
      'open' => $this->t('Opens'),
      'close' => $this->t('Closes'),
    ];
  }

  /**
   * @return array
   */
  public function getWeekdays() {
    return [
      'monday' => $this->t('Monday'),
      'tuesday' => $this->t('Tuesday'),
      'wednesday' => $this->t('Wednesday'),
      'thursday' => $this->t('Thursday'),
      'friday' => $this->t('Friday'),
      'saturday' => $this->t('Saturday'),
      'sunday' => $this->t('Sunday'),
    ];
  }

  /**
   * @param $string
   *
   * @return int
   */
  public function TimeToInt($string) {
    $numbers = explode(':', $string);
    return $numbers[0] * 60 + $numbers[1];
  }

  /**
   * @param $int
   *
   * @return string
   */
  public function IntToTime($int) {
    if ($int == 3600) {
      return '00:00';
    }
    if (floor($int / 60) > 9) {
      $hours = strval(floor($int / 60));
    } else {
      $hours = '0' . strval(floor($int / 60));
    }
    if ($int % 60 > 9) {
      $minutes = strval($int % 60);
    } else {
      $minutes = '0' . strval($int % 60);
    }
    return $hours . ":" . $minutes;
  }

  /**
   * @param int $timestamp Unix timestamp
   * @return string
   */
  public function formatDate($timestamp) {
    return $this->dateFormatter->format($timestamp, 'opening_hours');
  }

  /**
   * @param bool $active
   * @param int $open
   * @param int $close
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup|string
   */
  public function formatOpeningHours($active, $open, $close, $comment = '') {
    if (!$active) {
      $result = $this->t('Closed');
    } else {
      $result = $this->IntToTime($open) . ' - ' . $this->IntToTime($close);
    }
    if (!empty($comment)) {
      $result .= ' (' . $comment . ')';
    }
    return $result;
  }

}
