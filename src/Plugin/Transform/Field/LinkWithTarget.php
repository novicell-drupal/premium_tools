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
 *  title = "Link with target",
 *  description = "A link with a target",
 *  types = {
 *    "link_with_target"
 *  }
 * )
 */
class LinkWithTarget extends FieldTransformBase {

  public function transformMultiple(FieldItemListInterface $items, $langcode): array {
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
