<?php

namespace Drupal\premium_tools\Plugin\Field\FieldWidget;

use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\link\Plugin\Field\FieldWidget\LinkWidget;

/**
 * Plugin implementation of the 'link' widget.
 *
 * @FieldWidget(
 *   id = "link_with_target",
 *   label = @Translation("Link with target"),
 *   field_types = {
 *     "link_with_target"
 *   }
 * )
 */
class LinkWithTargetWidget extends LinkWidget {

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings() {
    $settings = parent::defaultSettings();
    $settings['target_blank'] = 0;
    return $settings;
  }

  /**
   * {@inheritdoc}
   */
  public function formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state) {
    $widget = parent::formElement($items, $delta, $element, $form, $form_state);
    $value = $items[$delta]->getValue();

    $widget['target_blank'] = [
      '#type' => 'checkbox',
      '#default_value' => !empty($value['target_blank']) ? $value['target_blank'] : 0,
      '#title' => $this->t('Open in a new window'),
    ];

    return $widget;
  }


}
