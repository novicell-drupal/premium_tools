<?php

namespace Drupal\premium_tools\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\FieldItemListInterface;
use Drupal\file\Plugin\Field\FieldFormatter\GenericFileFormatter;

/**
 * Plugin implementation of the 'file_default_in_new_tab' formatter.
 *
 * @FieldFormatter(
 *   id = "file_default_in_new_tab",
 *   label = @Translation("Generic file in new tab"),
 *   field_types = {
 *     "file"
 *   }
 * )
 */
class GenericFileInNewTabFormatter extends GenericFileFormatter {

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $elements = parent::viewElements( $items, $langcode);
    foreach($elements as $delta => $element) {
      $elements[$delta]['#attributes'] += ['target' => '_blank'];
    }
    return $elements;
  }

}
