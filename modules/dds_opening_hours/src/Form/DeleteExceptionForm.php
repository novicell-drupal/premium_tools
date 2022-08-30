<?php

namespace Drupal\dds_opening_hours\Form;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Datetime\DateFormatter;
use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\dds_opening_hours\OpeningHours;
use Drupal\dds_opening_hours\OpeningHoursStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;

class DeleteExceptionForm extends ConfirmFormBase {

  protected $schedule;

  protected $exception;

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
   * {@inheritdoc}
   */
  public function getQuestion() {
    return $this->t('Are you sure you want to delete the exception on %date from the %schedule schedule?', ['%date' => $this->openingHours->formatDate($this->exception['timestamp']), '%schedule' => $this->schedule['name']]);
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl() {
    return Url::fromRoute('opening_hours.schedule.edit', ['id' => $this->schedule['id']]);
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'opening_hours_delete_exception';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $id = NULL, $date = NULL) {
    $this->schedule = $this->storage->load($id);
    $timestamp = strtotime($date);
    $this->exception = $this->storage->loadException($id, $timestamp);

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->storage->deleteException($this->exception['id'], $this->exception['timestamp']);
    $this->messenger()->addStatus($this->t('The exception on %date has been deleted.', ['%date' => $this->openingHours->formatDate($this->exception['timestamp'])]));
    Cache::invalidateTags(['opening_hours:' . $this->exception['id']]);
    $form_state->setRedirectUrl(Url::fromRoute('opening_hours.schedule.edit', ['id' => $this->schedule['id']]));
  }

}
