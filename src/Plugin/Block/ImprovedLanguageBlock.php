<?php

namespace Drupal\premium_tools\Plugin\Block;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Entity\TranslatableInterface;
use Drupal\Core\Path\PathMatcherInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use UnexpectedValueException;

/**
 * Provides an 'Improved Language switcher' block.
 *
 * @Block(
 *   id = "improved_language_block",
 *   admin_label = @Translation("Improved Language switcher"),
 *   category = @Translation("Premium"),
 *   deriver = "Drupal\language\Plugin\Derivative\LanguageBlock"
 * )
 */
class ImprovedLanguageBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * The language manager.
   *
   * @var \Drupal\Core\Language\LanguageManagerInterface
   */
  protected $languageManager;

  /**
   * The path matcher.
   *
   * @var \Drupal\Core\Path\PathMatcherInterface
   */
  protected $pathMatcher;

  /**
   * Constructs an ImprovedLanguageBlock object.
   *
   * @param array $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $plugin_id
   *   The plugin_id for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\Core\Language\LanguageManagerInterface $language_manager
   *   The language manager.
   * @param \Drupal\Core\Path\PathMatcherInterface $path_matcher
   *   The path matcher.
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, LanguageManagerInterface $language_manager, PathMatcherInterface $path_matcher) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->languageManager = $language_manager;
    $this->pathMatcher = $path_matcher;
  }


  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    /** @var LanguageManagerInterface $language_manager */
    $language_manager = $container->get('language_manager');
    /** @var PathMatcherInterface $path_matcher */
    $path_matcher = $container->get('path.matcher');
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $language_manager,
      $path_matcher
    );
  }


  /**
   * {@inheritdoc}
   */
  protected function blockAccess(AccountInterface $account) {
    $access = $this->languageManager->isMultilingual() ? AccessResult::allowed() : AccessResult::forbidden();
    return $access->addCacheTags(['config:configurable_language_list']);
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $build = [];
    $route_name = $this->pathMatcher->isFrontPage() ? '<front>' : '<current>';
    $type = $this->getDerivativeId();
    $url = Url::fromRoute($route_name);

    $links = $this->languageManager->getLanguageSwitchLinks($type, $url);

    // Get route parameter keys and try to look up a valid entity
    $route_params = \Drupal::routeMatch()->getRawParameters()->keys();
    $entity = NULL;
    if (isset($route_params)) {
      foreach ($route_params as $parameter_key) {
        $entity = \Drupal::routeMatch()->getParameter($parameter_key);
        if (!is_null($entity)) {
          break;
        }
      }
    }

    \Drupal::logger('language_switcher')->error('Frontpage is not translatable');
    $front_entity = $this->getFrontpageEntity();
    if (empty($front_entity)) {
      \Drupal::logger('language_switcher')->error('Could not find any frontpage');
      return ['#markup' => ''];
    }
    if (!$front_entity instanceof TranslatableInterface) {
      \Drupal::logger('language_switcher')->error('Frontpage is not translatable');
      return ['#markup' => ''];
    }
    foreach ($links->links as $langcode => $link){
      // Remove link if no translation was created for the entity.
      if (!$front_entity->getTranslationStatus($langcode)) {
        unset($links->links[$langcode]);
        continue;
      }
      // Remove link, if user doesn't have access to the unpublished entity.
      if (!$front_entity->getTranslation($langcode)->access('view')) {
        unset($links->links[$langcode]);
        continue;
      }
      $links->links[$langcode]['url'] = $front_entity->getTranslation($langcode)->toUrl();
    }

    // TODO Improve upon this to make v2
    /*foreach ($links->links as $langcode => $link){
      if($entity instanceof TranslatableInterface) {
        // Remove link if no translation was created for the entity.
        if (!$entity->getTranslationStatus($langcode)) {
          unset($links->links[$langcode]);
          continue;
        }
        // Remove link, if user doesn't have access to the unpublished entity.
        $current_user = \Drupal::currentUser();
        if (!$entity->getTranslation($langcode)->access('view', $current_user->getAccount())) {
          unset($links->links[$langcode]);
        }
      }
    }*/

    if(count($links->links) <= 1) {
      return ['#markup' => ''];
    }

    if (isset($links->links)) {
      $build = [
        '#theme' => 'links__language_block',
        '#links' => $links->links,
        '#attributes' => [
          'class' => [
            "language-switcher-{$links->method_id}"
          ],
        ],
        '#set_active_class' => TRUE,
      ];
    }
    return $build;
  }

  /**
   * @return \Drupal\Core\Entity\ContentEntityInterface|\Drupal\Core\Entity\EntityInterface|null
   */
  public function getFrontpageEntity() {
    $frontpage = NULL;
    $config = \Drupal::config('system.site');

    // Get frontpage from config
    $front_uri = $config->get('page.front');
    if (empty($front_uri)) {
      \Drupal::logger('language_switcher')
        ->warning(
          'Frontpage is currently not set'
        );
      return NULL;
    }
    // Assume it's internal and get route params.
    $url = Url::fromUri("internal:" . $front_uri);
    if ($url->isExternal()) {
      return NULL;
    }
    try {
      $params = $url->getRouteParameters();
    } catch (UnexpectedValueException $exception) {
      return NULL;
    }
    $frontpage_type = key($params);
    try {
      /** @var \Drupal\Core\Entity\ContentEntityInterface $frontpage */
      $frontpage = \Drupal::entityTypeManager()
        ->getStorage($frontpage_type)
        ->load($params[$frontpage_type]);
    } catch (\Throwable $e) {
      /** @var \Psr\Log\LoggerInterface $logger */
      \Drupal::logger('language_switcher')
        ->error(
          'An error occured while trying to get the frontpage entity: %s',
          ['%s' => $e->getMessage()]
        );
    }

    // Get translated version, if it exists.
    $current_language = \Drupal::languageManager()->getCurrentLanguage()->getId(
    );
    if ($frontpage && $frontpage->hasTranslation($current_language)) {
      $frontpage = $frontpage->getTranslation($current_language);
    }

    return $frontpage;
  }

  /**
   * {@inheritdoc}
   *
   * @todo Make cacheable in https://www.drupal.org/node/2232375.
   */
  public function getCacheMaxAge() {
    return 0;
  }

}
