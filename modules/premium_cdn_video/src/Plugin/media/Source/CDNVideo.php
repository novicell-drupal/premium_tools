<?php

namespace Drupal\premium_cdn_video\Plugin\media\Source;

use Drupal\Core\Form\FormStateInterface;
use Drupal\media\MediaSourceBase;
use Drupal\media\MediaInterface;
use Drupal\media\MediaTypeInterface;

/**
 * Provides a media source plugin for Media CDN Video resources.
 **
 * @MediaSource(
 *   id = "cdn_video",
 *   label = @Translation("CDN Video file"),
 *   description = @Translation("Use external video source files for reusable media."),
 *   allowed_field_types = {"string"},
 *   default_thumbnail_filename = "video.png"
 * )
 */
class CDNVideo extends MediaSourceBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'source_field' => '',
      'preview_field' => '',
    ];
  }

  /**
   * @var string[]
   */
  protected $allowedPreviewTypes = ['image'];

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildConfigurationForm($form, $form_state);

    $options = $this->getPreviewFieldOptions();
    $form['preview_field'] = [
      '#type' => 'select',
      '#title' => $this->t('Field with preview information'),
      '#default_value' => $this->configuration['preview_field'] ?? '',
      '#empty_option' => $this->t('- Create -'),
      '#options' => $options,
      '#description' => $this->t('Select the field that will store preview information about the media item. If "Create" is selected a new field will be automatically created.'),
    ];

    if (!$options && $form_state->get('operation') === 'add') {
      $form['preview_field']['#access'] = FALSE;
      $field_definition = $this->fieldTypeManager->getDefinition(reset($this->allowedPreviewTypes));
      $form['preview_field_message'] = [
        '#markup' => $this->t('%field_type field will be automatically created on this type to store the preview information about the media item.', [
          '%field_type' => $field_definition['label'],
        ]),
      ];
    }
    elseif ($form_state->get('operation') === 'edit') {
      $form['preview_field']['#access'] = FALSE;
      $fields = $this->entityFieldManager->getFieldDefinitions('media', $form_state->get('type')->id());
      $label = '';
      if (isset($fields[$this->configuration['preview_field']])) {
        $label = $fields[$this->configuration['preview_field']]->getLabel();
      }
      $form['preview_field_message'] = [
        '#markup' => $this->t('%field_name field is used to store preview information about the media item.', [
          '%field_name' => $label,
        ]),
      ];
    }

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    parent::submitConfigurationForm($form, $form_state);

    // If no source field is explicitly set, create it now.
    if (empty($this->configuration['preview_field'])) {
      $field_storage = $this->createPreviewFieldStorage();
      $field_storage->save();
      $this->configuration['source_field'] = $field_storage->getName();
    }
  }

  protected function createPreviewFieldStorage() {
    return $this->entityTypeManager
      ->getStorage('field_storage_config')
      ->create([
        'entity_type' => 'media',
        'field_name' => $this->getPreviewFieldName(),
        'type' => reset($this->allowedPreviewTypes),
      ]);
  }

  /**
   * Determine the name of the source field.
   *
   * @return string
   *   The source field name. If one is already stored in configuration, it is
   *   returned. Otherwise, a new, unused one is generated.
   */
  protected function getPreviewFieldName() {
    // Some media sources are using a deriver, so their plugin IDs may contain
    // a separator (usually ':') which is not allowed in field names.
    $base_id = 'field_media_image';
    $tries = 0;
    $storage = $this->entityTypeManager->getStorage('field_storage_config');

    // Iterate at least once, until no field with the generated ID is found.
    do {
      $id = $base_id;
      // If we've tried before, increment and append the suffix.
      if ($tries) {
        $id .= '_' . $tries;
      }
      $field = $storage->load('media.' . $id);
      $tries++;
    } while ($field);

    return $id;
  }

  /**
   * Get the source field options for the media type form.
   *
   * This returns all fields related to media entities, filtered by the allowed
   * field types in the media source annotation.
   *
   * @return string[]
   *   A list of source field options for the media type form.
   */
  protected function getPreviewFieldOptions() {
    // If there are existing fields to choose from, allow the user to reuse one.
    $options = [];
    foreach ($this->entityFieldManager->getFieldStorageDefinitions('media') as $field_name => $field) {
      $allowed_type = in_array($field->getType(), $this->allowedPreviewTypes, TRUE);
      if ($allowed_type && !$field->isBaseField()) {
        $options[$field_name] = $field->getLabel();
      }
    }
    return $options;
  }

  /**
   * {@inheritdoc}
   */
  public function getMetadataAttributes() {
    return [
      'thumbnail_uri' => $this->t('Local URI of the thumbnail'),
      'url' => $this->t('The source URL of the resource'),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getMetadata(MediaInterface $media, $attribute_name) {
    switch ($attribute_name) {
      case 'default_name':
        return '';

      case 'thumbnail_uri':
        if($media->hasField($this->configuration['preview_field']) && !$media->get($this->configuration['preview_field'])->isEmpty()) {
          /** @var \Drupal\file\FileInterface $file */
          $file = $media->get($this->configuration['preview_field'])->entity;
          if ($file) {
            $uri = $file->getFileUri();
            return $uri;
          }
        }
        return NULL;

      case 'url':
        return $media->get($this->configuration['source_field'])->value;

    }

    return parent::getMetadata($media, $attribute_name);
  }

  /**
   * {@inheritdoc}
   */
  public function createSourceField(MediaTypeInterface $type) {
    $label = (string) $this->t('@type URL', [
      '@type' => 'CDN Video',
    ]);
    return parent::createSourceField($type)->set('label', $label);
  }

  /**
   * {@inheritdoc}
   */
  public function getPreviewFieldDefinition(MediaTypeInterface $type) {
    // Nothing to do if no source field is configured yet.
    $field = $this->configuration['preview_field'];
    if ($field) {
      // Even if we do know the name of the source field, there is no
      // guarantee that it already exists.
      $fields = $this->entityFieldManager->getFieldDefinitions('media', $type->id());
      return isset($fields[$field]) ? $fields[$field] : NULL;
    }
    return NULL;
  }
}
