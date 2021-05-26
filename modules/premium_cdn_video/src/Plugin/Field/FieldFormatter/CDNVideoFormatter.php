<?php
namespace Drupal\premium_cdn_video\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;

/**
 * Plugin implementation of the 'cdn_video_formatter' formatter.
 *
 * @FieldFormatter(
 *   id = "cdn_video_formatter",
 *   label = @Translation("CDN Video formatter"),
 *   field_types = {
 *     "string"
 *   }
 * )
 */
class CDNVideoFormatter extends FormatterBase {

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $elements = [];

    foreach ($items as $delta => $item) {
      $elements[$delta] = [
        '#markup' => '<video width="560" height="315" autoplay controls><source src="' . $item->value . '" type="video/mp4"></video>',
      ];
    }

    return $elements;
  }

}
