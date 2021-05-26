<?php

/**
 * Implements hook_locale_translation_projects_alter().
 */
function premium_cdn_video_locale_translation_projects_alter(&$projects) {
  $module_handler = \Drupal::service('module_handler');
  $path = $module_handler->getModule('premium_cdn_video')->getPath();
  $projects['premium_cdn_video']['info']['interface translation server pattern'] = $path . '/translations/%language.po';
}
