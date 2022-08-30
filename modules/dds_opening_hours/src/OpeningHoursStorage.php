<?php

namespace Drupal\dds_opening_hours;

use Drupal\Core\Database\Connection;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use PDO;

class OpeningHoursStorage {

  /**
   * @var \Drupal\Core\Database\Connection
   */
  private $connection;

  /**
   * @var \Drupal\Core\Logger\LoggerChannelInterface
   */
  private $logger;

  /**
   * OpeningHoursStorage constructor.
   *
   * @param \Drupal\Core\Database\Connection $connection
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $loggerChannelFactory
   */
  public function __construct(Connection $connection, LoggerChannelFactoryInterface $loggerChannelFactory) {
    $this->connection = $connection;
    $this->logger = $loggerChannelFactory->get('dds_opening_hours');
  }

  /**
   * @param $name
   * @param $owner
   *
   * @return int|null
   */
  public function addSchedule($name, $owner) {
    $values = [
      'default' => 0,
      'name' => $name,
      'owner' => $owner
    ];
    try {
      return intval($this->connection->insert('opening_hours')
        ->fields($values)
        ->execute());
    } catch (\Exception $exception) {
      return NULL;
    }
  }

  /**
   * @param array $exception
   *
   * @return bool
   */
  public function addException(array $exception) {
    try {
      $this->connection->insert('opening_hours_exceptions')
        ->fields($exception)
        ->execute();
      return TRUE;
    } catch (\Exception $exception) {
      return FALSE;
    }
  }

  /**
   * @param int $id
   *
   * @return array|null
   */
  public function load($id) {
    $schedules = $this->loadMultiple([$id]);
    if (is_array($schedules)) {
      return $schedules[$id];
    }

    return NULL;
  }

  /**
   * @param array $ids
   *
   * @return array
   */
  public function loadMultiple(array $ids) {
    $query = $this->connection->select('opening_hours', 'oh');
    $query->fields('oh')
      ->fields('oh')
      ->condition('oh.id', $ids, 'IN');
    $result = $query->execute()->fetchAllAssoc('id', PDO::FETCH_ASSOC);
    if (in_array(-1, $ids) || in_array('-1', $ids)) {
      $query = $this->connection->select('opening_hours', 'oh');
      $query->fields('oh')
        ->fields('oh')
        ->condition('oh.default', 1);
      $result[-1] = $query->execute()->fetchAssoc('id', PDO::FETCH_ASSOC);
    }
    return $result;
  }

  /**
   * @param array $ids
   *
   * @return array
   */
  public function loadAll() {
    $query = $this->connection->select('opening_hours', 'oh');
    $query->fields('oh')
      ->fields('oh');
    return $query->execute()->fetchAllAssoc('id', PDO::FETCH_ASSOC);
  }

  /**
   * @return int
   */
  public function getDefaultSchedule() {
    $query = $this->connection->select('opening_hours', 'oh');
    $query->fields('oh')
      ->fields('oh', ['id'])
      ->condition('oh.default', 1);
    return intval($query->execute()->fetchCol());
  }

  /**
   * @param int $id
   * @param $timestamp
   *
   * @return array|null
   */
  public function loadException($id, $timestamp) {
    $query = $this->connection->select('opening_hours_exceptions', 'ohe');
    if ($id === -1 || $id === '-1') {
      $id = $this->getDefaultSchedule();
    }
    $query->fields('ohe')
      ->condition('ohe.id', $id)
      ->condition('ohe.timestamp', $timestamp);
    return $query->execute()->fetchAssoc();
  }

  /**
   * @param int $id
   *
   * @return array|null
   */
  public function loadExceptions($id) {
    if ($id === -1 || $id === '-1') {
      $id = $this->getDefaultSchedule();
    }
    $query = $this->connection->select('opening_hours_exceptions', 'ohe');
    $query->fields('ohe')
      ->condition('ohe.id', $id);
    return $query->execute()->fetchAllAssoc('timestamp', PDO::FETCH_ASSOC);
  }

  /**
   * @param int $id
   *
   * @return array|null
   */
  public function loadFutureExceptions($id) {
    if ($id === -1 || $id === '-1') {
      $id = $this->getDefaultSchedule();
    }
    $query = $this->connection->select('opening_hours_exceptions', 'ohe');
    $query->fields('ohe')
      ->condition('ohe.id', $id)
    ->condition('ohe.timestamp', strtotime('yesterday'), '>');
    return $query->execute()->fetchAllAssoc('timestamp', PDO::FETCH_ASSOC);
  }

  /**
   * @param array $schedule
   *
   * @return \Drupal\Core\Database\StatementInterface|int|string|null
   */
  public function saveSchedule(array $schedule) {
    $values = $schedule;
    unset($values['id']);
    return $this->connection->update('opening_hours')
      ->fields($values)
      ->condition('id', $schedule['id'])
      ->execute();
  }

  /**
   * @param array $exception
   *
   * @return \Drupal\Core\Database\StatementInterface|int|string|null
   */
  public function saveException(array $exception) {
    $values = $exception;
    unset($values['id']);
    unset($values['timestamp']);
    return $this->connection->update('opening_hours_exceptions')
      ->fields($values)
      ->condition('id', $exception['id'])
      ->condition('timestamp', $exception['timestamp'])
      ->execute();
  }

  /**
   * @param $id
   *
   * @return bool
   */
  public function delete($id) {
    try {
      $this->connection->delete('opening_hours_exceptions')
        ->condition('id', $id)
        ->execute();
      $this->connection->delete('opening_hours')
        ->condition('id', $id)
        ->execute();
      return TRUE;
    } catch (\Exception $exception) {
      return FALSE;
    }
  }

  /**
   * @param $id
   * @param $timestamp
   *
   * @return \Drupal\Core\Database\StatementInterface|int|string|null
   */
  public function deleteException($id, $timestamp) {
    try {
      return $this->connection->delete('opening_hours_exceptions')
        ->condition('id', $id)
        ->condition('timestamp', $timestamp)
        ->execute();
    } catch (\Exception $exception) {
      return FALSE;
    }
  }

  /**
   * @return bool
   */
  public function setAllToNotDefault() {
    try {
      $this->connection->update('opening_hours_exceptions')
        ->fields(['default' => 0])
        ->execute();
      return TRUE;
    } catch (\Exception $exception) {
      return FALSE;
    }
  }
}
