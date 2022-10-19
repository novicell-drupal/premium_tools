<?php

namespace Drupal\premium_tools\Plugin\Transform\Field;

use Drupal\Core\Field\FieldItemInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Url;
use Drupal\transform_api\Annotation\FieldTransform;
use Drupal\transform_api\FieldTransformBase;

/**
 * @FieldTransform(
 *  id = "link_with_target",
 *  label = @Translation("Link with target"),
 *  field_types = {
 *    "link_with_target"
 *  }
 * )
 */
class LinkWithTargetTransform extends FieldTransformBase {

  public function transformElements(FieldItemListInterface $items, $langcode): array {
    $values = [];
    /** @var FieldItemInterface $item */
    foreach ($items as $delta => $item) {
      if (!empty($item->getValue())) {
        $link = [];
        if (!empty($item->getValue()['title'])) {
          $link['title'] = $item->getValue()['title'];
        }
        if (!empty($item->getValue()['uri'])) {
          $url = Url::fromUri($item->getValue()['uri']);
          $link['url'] = $url->toString();
        }
        if (!empty($item->getValue()['target_blank'])) {
          $link['target'] = '_blank';
        } else {
          $link['target'] = '';
        }
        $values[$delta] = $link;
      }
    }
    return $values;
  }
}
