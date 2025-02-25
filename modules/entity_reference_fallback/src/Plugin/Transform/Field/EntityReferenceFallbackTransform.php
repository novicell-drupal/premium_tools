<?php
namespace Drupal\entity_reference_fallback\Plugin\Transform\Field;

use Drupal\atoms\Atom;
use Drupal\atoms\AtomsStorage;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Field\FieldItemInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\transform_api\FieldTransformBase;
use Drupal\transform_api\Plugin\Transform\Field\EntityReferenceLinksTransform;
use Drupal\transform_api\Plugin\Transform\Field\EntityTransform;
use Drupal\transform_api\Repository\EntityTransformRepositoryInterface;

/**
 * @FieldTransform(
 *  id = "entity_reference_fallback_transform",
 *  label = @Translation("Entity reference fallback transform"),
 *  field_types = {
 *    "entity_reference",
 *    "entity_reference_revisions"
 *  }
 * )
 */
class EntityReferenceFallbackTransform extends EntityTransform {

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

  /**
   * {@inheritdoc}
   */
  public function transformElements(FieldItemListInterface $items, $langcode) {
    $elements = parent::transformElements($items, $langcode);
    if (empty($elements)) {
      $machine_name = $this->getSetting('atom');
      $transform_mode = $this->getSetting('transform_mode');
      if (!empty($machine_name)) {
        $atom = Atom::load($machine_name);
        if (!empty($atom)) {
          if (method_exists(\Drupal\transform_api\Transform\EntityTransform::class, 'createFromMultipleEntities')) {
            $elements = \Drupal\transform_api\Transform\EntityTransform::createFromMultipleEntities($atom->view()
              ->toValue(), $transform_mode)->transform();
          } else {
            $elements = (new \Drupal\transform_api\Transform\EntityTransform($atom->view()
              ->toValue(), $transform_mode))->transform();
          }
          $cacheability = CacheableMetadata::createFromRenderArray($elements);
          $cacheability->addCacheableDependency($atom);
          $cacheability->applyTo($elements);
        }
      }
    }
    return $elements;
  }

  protected function getAtomsStorage(): AtomsStorage {
    /** @var \Drupal\atoms\AtomsStorage $atoms */
    $atoms = \Drupal::service('atoms.storage');
    return $atoms;
  }

}
