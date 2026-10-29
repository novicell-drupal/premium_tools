<?php

namespace Drupal\premium_tools\Plugin\Transform\Field;

use Drupal\Core\Field\FieldItemInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Url;
use Drupal\transform_api\Annotation\FieldTransform;
use Drupal\transform_api\FieldTransformBase;
use Symfony\Component\Routing\Exception\RouteNotFoundException;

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
          try {
            $url = Url::fromUri($item->getValue()['uri']);
            $link['url'] = $url->toString();
          }
          catch (\InvalidArgumentException | RouteNotFoundException $e) {
            // Legacy content can contain invalid URIs or unroutable links.
            // Omit the link so one invalid value cannot break the response.
            continue;
          }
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
