<?php

namespace Drupal\premium_tools\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\link\Plugin\Field\FieldFormatter\LinkSeparateFormatter;

/**
 * Plugin implementation of the 'link_separate' formatter.
 *
 * @FieldFormatter(
 *   id = "link_with_target",
 *   label = @Translation("Link with target"),
 *   field_types = {
 *     "link_with_target"
 *   }
 * )
 */
class LinkWithTargetFormatter extends LinkSeparateFormatter {

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $elements = parent::viewElements($items, $langcode);
  
    $entity = $items->getEntity();
  
    foreach ($items as $delta => $item) {
      if (!isset($elements[$delta])) {
        continue;
      }
  
      $elements[$delta]['#theme'] = 'link_with_target';
      $elements[$delta]['#target_blank'] = (bool) $item->target_blank;
      $elements[$delta]['#cache']['tags'] = $entity->getCacheTags();  
      $elements[$delta]['#cache']['contexts'][] = 'languages';
    }
  
    return $elements;
  }

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings() {
    return [];
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, FormStateInterface $form_state) {
    return [];
  }

  /**
   * {@inheritdoc}
   */
  public function settingsSummary() {
    return [];
  }


}
