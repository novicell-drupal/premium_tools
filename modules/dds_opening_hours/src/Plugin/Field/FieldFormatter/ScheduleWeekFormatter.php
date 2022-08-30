<?php

namespace Drupal\dds_opening_hours\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\dds_opening_hours\OpeningHours;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Plugin implementation of the 'opening_hours_schedule_week' formatter.
 *
 * @FieldFormatter(
 *   id = "opening_hours_schedule_week",
 *   module = "dds_opening_hours",
 *   label = @Translation("Week schedule"),
 *   field_types = {
 *     "opening_hours_schedule"
 *   }
 * )
 */
class ScheduleWeekFormatter extends FormatterBase {

  /**
   * @var \Drupal\dds_opening_hours\OpeningHours
   */
  protected $openingHours;

  /**
   * Constructs a FormatterBase object.
   *
   * @param string $plugin_id
   *   The plugin_id for the formatter.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\Core\Field\FieldDefinitionInterface $field_definition
   *   The definition of the field to which the formatter is associated.
   * @param array $settings
   *   The formatter settings.
   * @param string $label
   *   The formatter label display setting.
   * @param string $view_mode
   *   The view mode.
   * @param array $third_party_settings
   *   Any third party settings.
   * @param \Drupal\dds_opening_hours\OpeningHours $openingHours
   */
  public function __construct($plugin_id, $plugin_definition, FieldDefinitionInterface $field_definition, array $settings, $label, $view_mode, array $third_party_settings, OpeningHours $openingHours) {
    parent::__construct($plugin_id, $plugin_definition, $field_definition, $settings, $label, $view_mode, $third_party_settings);
    $this->openingHours = $openingHours;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static($plugin_id, $plugin_definition, $configuration['field_definition'], $configuration['settings'], $configuration['label'], $configuration['view_mode'], $configuration['third_party_settings'], $container->get('opening_hours'));
  }

  /**
   * Builds a renderable array for a field value.
   *
   * @param \Drupal\Core\Field\FieldItemListInterface $items
   *   The field values to be rendered.
   * @param string $langcode
   *   The language that should be used to render the field.
   *
   * @return array
   *   A renderable array for $items, as an array of child elements keyed by
   *   consecutive numeric indexes starting from 0.
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {

    $elements = array();

    foreach ($items as $delta => $item) {
      $elements[$delta] = $this->openingHours->viewWeek($item->value);
    }

    return $elements;
  }
}
