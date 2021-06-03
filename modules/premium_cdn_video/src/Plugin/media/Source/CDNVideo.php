<?php

namespace Drupal\premium_cdn_video\Plugin\media\Source;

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
        if($media->hasField('field_media_image') && !$media->get('field_media_image')->isEmpty()) {
          /** @var \Drupal\file\FileInterface $file */
          $file = $media->get('field_media_image')->getEntity();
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

}
