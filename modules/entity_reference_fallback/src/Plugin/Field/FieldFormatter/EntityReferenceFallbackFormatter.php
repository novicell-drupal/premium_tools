<?php

namespace Drupal\entity_reference_fallback\Plugin\Field\FieldFormatter;

use Drupal\atoms\Atom;
use Drupal\atoms\AtomsStorage;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Field\EntityReferenceFieldItemListInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\Plugin\Field\FieldFormatter\EntityReferenceEntityFormatter;
use Drupal\Core\Form\FormStateInterface;

/**
 * Plugin implementation of the 'entity_reference_entity_fallback' formatter.
 *
 * @FieldFormatter(
 *   id = "entity_reference_entity_fallback",
 *   label = @Translation("Rendered entity with fallback"),
 *   description = @Translation("Display the referenced entities rendered by entity_view() with fallback from an Atom."),
 *   field_types = {
 *     "entity_reference"
 *   }
 * )
 */
class EntityReferenceFallbackFormatter extends EntityReferenceEntityFormatter {

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings() {
    return [
        'atom' => '',
      ] + parent::defaultSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, FormStateInterface $form_state) {
    $elements = parent::settingsForm($form, $form_state);

    $elements['atom'] = [
      '#type' => 'select',
      '#options' => $this->getAtomsStorage()->getTitles(),
      '#title' => $this->t('Fallback value'),
      '#default_value' => $this->getSetting('atom'),
      '#required' => TRUE,
    ];

    return $elements;
  }

  /**
   * {@inheritdoc}
   */
  public function settingsSummary() {
    $summary = parent::settingsSummary();

    $machine_name = $this->getSetting('atom');
    if (!empty($machine_name)) {
      $atom = Atom::load($machine_name);
      if (!empty($atom)) {
        $summary[] = $this->t('Fallback to @atom', ['@atom' => $atom->getTitle()]);
      }
    }

    return $summary;
  }

  protected function getAtomsStorage(): AtomsStorage {
    /** @var \Drupal\atoms\AtomsStorage $atoms */
    $atoms = \Drupal::service('atoms.storage');
    return $atoms;
  }

  /**
   * {@inheritdoc}
   */
  protected function getEntitiesToView(EntityReferenceFieldItemListInterface $items, $langcode) {
    $entities = parent::getEntitiesToView($items, $langcode);
    if (empty($entities)) {
      $machine_name = $this->getSetting('atom');
      if (!empty($machine_name)) {
        $atom = Atom::load($machine_name);
        if (!empty($atom)) {
          $entities = $atom->view()->toValue();
        }
      }
    }
    return $entities;
  }


  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $elements = parent::viewElements($items, $langcode);
    $machine_name = $this->getSetting('atom');
    if (!empty($machine_name)) {
      $atom = Atom::load($machine_name);
      if (!empty($atom)) {
        $cacheability = CacheableMetadata::createFromRenderArray($elements);
        $cacheability->addCacheableDependency($atom);
        $cacheability->applyTo($elements);
      }
    }
    return $elements;
  }

}
