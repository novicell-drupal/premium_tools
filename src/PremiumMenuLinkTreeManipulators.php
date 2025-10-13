<?php

namespace Drupal\premium_tools;

use Drupal\Core\Entity\TranslatableInterface;
use Drupal\Core\Language\LanguageInterface;
use Drupal\menu_link_content\Plugin\Menu\MenuLinkContent;

class PremiumMenuLinkTreeManipulators {

  /**
   * Flattens the tree to a single level.
   *
   * @param \Drupal\Core\Menu\MenuLinkTreeElement[] $tree
   *   The menu link tree to manipulate.
   *
   * @return \Drupal\Core\Menu\MenuLinkTreeElement[]
   *   The manipulated menu link tree.
   */
  public function filterCurrentLanguage(array $tree) {
    $langcode = \Drupal::languageManager()->getCurrentLanguage(LanguageInterface::TYPE_CONTENT)->getId();
    $new_tree = [];
    foreach ($tree as $key => $v) {
      if ($tree[$key]->subtree) {
        $tree[$key]->subtree = $this->filterCurrentLanguage($tree[$key]->subtree);
      }
      $link = $tree[$key]->link;
      if ($link instanceof MenuLinkContent) {
        if ($link->getEntity()->hasTranslation($langcode)) {
          $new_tree[$key] = $tree[$key];
        }
      } else {
        $new_tree[$key] = $tree[$key];
      }
    }
    return $new_tree;
  }
}
