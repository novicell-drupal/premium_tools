<?php

namespace Drupal\premium_tools\Plugin\Field\FieldType;

use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\link\Plugin\Field\FieldType\LinkItem;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\TypedData\DataDefinition;

/**
 * Plugin implementation of the 'button_with_target' field type.
 *
 * @FieldType(
 *   id = "button_with_target",
 *   label = @Translation("Button"),
 *   description = @Translation("Button with style and target option."),
 *   default_widget = "button_with_target",
 *   default_formatter = "button_with_target"
 * )
 */
class Button extends LinkItem {

  /**
   * {@inheritdoc}
   */
  public static function defaultStorageSettings() {
    return [
        'allowed_values' => '',
      ] + parent::defaultStorageSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function storageSettingsForm(array &$form, FormStateInterface $form_state, $has_data) {
    $allowed_values = $this->getSetting('allowed_values');

    $element['allowed_values'] = [
      '#type' => 'textarea',
      '#title' => t('Allowed button styles list'),
      '#default_value' => $allowed_values,
      '#rows' => 10,
      '#description' => $this->t('Enter one value per line in the format key|label.'),
    ];

    return $element;
  }

  /**
   * {@inheritdoc}
   */
  public static function defaultFieldSettings() {
    $settings = parent::defaultFieldSettings();
    $settings['title'] = DRUPAL_REQUIRED;
    return $settings;
  }

  /**
   * {@inheritdoc}
   */
  public function fieldSettingsForm(array $form, FormStateInterface $form_state) {
    return parent::fieldSettingsForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public static function propertyDefinitions(FieldStorageDefinitionInterface $field_definition) {
    $properties = parent::propertyDefinitions($field_definition);
    $properties['target_blank'] = DataDefinition::create('boolean')
      ->setLabel(new TranslatableMarkup('Open in a new window'))
      ->setRequired(TRUE);
    $properties['button_style'] = DataDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Button style'))
      ->setRequired(TRUE);

    return $properties;
  }

  /**
   * {@inheritdoc}
   */
  public static function schema(FieldStorageDefinitionInterface $field_definition) {
    $schema = parent::schema($field_definition);
    $schema['columns']['target_blank'] = [
      'type' => 'int',
      'size' => 'tiny',
    ];
    $schema['columns']['button_style'] = [
      'type' => 'varchar',
      'length' => '255',
    ];

    return $schema;
  }

  /**
   * {@inheritdoc}
   */
  public static function generateSampleValue(FieldDefinitionInterface $field_definition) {
    $values = parent::generateSampleValue($field_definition);

    $options = [];
    foreach(preg_split("/((\r?\n)|(\r\n?))/", $field_definition->getSetting('allowed_values')) as $value){
      $parts = explode('|', $value);
      if(count($parts) == 2) {
        $options[$parts[0]] = $parts[1];
      }
    }

    $values['button_style'] = array_rand($options);
    $values['target_blank'] = (rand(0, 1) == 1);

    return $values;
  }
}
