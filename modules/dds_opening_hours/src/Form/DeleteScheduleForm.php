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

class DeleteScheduleForm extends ConfirmFormBase {

  protected $schedule;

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
    return $this->t('Are you sure you want to delete the %schedule schedule?', ['%schedule' => $this->schedule['name']]);
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl() {
    return Url::fromRoute('opening_hours.schedules');
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'opening_hours_delete_schedule';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $id = NULL) {
    $this->schedule = $this->storage->load($id);

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->storage->delete($this->schedule['id']);
    $this->messenger()->addStatus($this->t('The schedule %schedule has been deleted.', ['%schedule' => $this->schedule['name']]));
    Cache::invalidateTags(['opening_hours:' . $this->schedule['id']]);
    $form_state->setRedirectUrl(Url::fromRoute('opening_hours.schedules'));
  }

}
