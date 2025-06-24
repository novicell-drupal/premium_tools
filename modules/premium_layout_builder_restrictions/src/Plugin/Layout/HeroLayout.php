<?php
namespace Drupal\premium_layout_builder_restrictions\Plugin\Layout;

use Drupal\Component\Plugin\Exception\ContextException;
use Drupal\Core\Breadcrumb\BreadcrumbBuilderInterface;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Plugin\Context\ContextRepositoryInterface;
use Drupal\Core\Plugin\Context\EntityContextDefinition;
use Drupal\Core\Routing\RouteMatch;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Routing\Router;
use Drupal\layout_builder\SectionStorageInterface;
use Drupal\premium_core\Plugin\Layout\BaseLayout;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Routing\Route;

/**
 * A layout for page headers.
 *
 * @Layout(
 *   id = "layout_hero_section",
 *   label = @Translation("Hero"),
 *   category = @Translation("Columns: 1"),
 *   path = "layouts/hero_section",
 *   template = "layout--hero-section",
 *   default_region = "content",
 *   icon_map = {
 *     {
 *       "content",
 *     }
 *   },
 *   regions = {
 *     "content" = {
 *       "label" = @Translation("Content"),
 *     }
 *   }
 * )
 */
class HeroLayout extends BaseLayout implements ContainerFactoryPluginInterface {

  /**
   * The breadcrumb manager.
   *
   * @var \Drupal\Core\Breadcrumb\BreadcrumbBuilderInterface
   */
  protected $breadcrumbManager;

  /**
   * Logger.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $logger;

  /**
   * The context repository.
   *
   * @var \Drupal\Core\Plugin\Context\ContextRepositoryInterface
   */
  protected ContextRepositoryInterface $contextRepository;

  /**
   * {@inheritdoc}
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, BreadcrumbBuilderInterface $breadcrumb_manager, ContextRepositoryInterface $contextRepository, LoggerChannelFactoryInterface $logger) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->breadcrumbManager = $breadcrumb_manager;
    $this->logger = $logger;
    $this->contextRepository = $contextRepository;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition)
  {
    /** @var \Drupal\Core\Routing\RouteMatchInterface $routeMatch */
    $routeMatch = $container->get('current_route_match');
    /** @var \Drupal\Core\Breadcrumb\BreadcrumbBuilderInterface $breadcrumb */
    $breadcrumb = $container->get('breadcrumb');
    /** @var \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger */
    $logger = $container->get('logger.factory');
    /** @var \Drupal\Core\Plugin\Context\ContextRepositoryInterface $contextRepository */
    $contextRepository = $container->get('context.repository');
    return new static($configuration, $plugin_id, $plugin_definition, $breadcrumb, $contextRepository, $logger);
  }

  /**
   * {@inheritdoc}
   */
  public function build(array $regions) {
    $build = parent::build($regions);
    $build['#attributes']['class'] = [
      'layout',
      $this->getPluginDefinition()->getTemplate()
    ];
    if (!$this->configuration['hide_breadcrumbs']) {
      $build['breadcrumbs'] = $this->buildBreadcrumbs();
    }
    return $build;
  }

  /**
   * Construct a RouteMatch based on the node
   *
   * @return RouteMatch|null
   */
  protected function getRouteMatch(): ?RouteMatch {
    $entity = $this->getEntity();
    if ($entity instanceof ContentEntityInterface) {
      /** @var Router $router */
      $router = \Drupal::service('router.no_access_checks');
      $url = $entity->toUrl();
      $pathInfo = $router->match($url->toString());
      return new RouteMatch($pathInfo['_route'], $pathInfo['_route_object'], ['node' => $entity], $url->getRouteParameters());
    }
    return NULL;
  }

  /**
   * @return array
   */
  public function buildBreadcrumbs(): array {
    $routeMatch = $this->getRouteMatch();
    if (is_null($routeMatch)) {
      return [];
    }
    $build = $this->breadcrumbManager->build($routeMatch)->toRenderable();

    $breadcrumb_json_data = [
      '@context' => 'http://schema.org',
      '@type' => 'BreadcrumbList',
      'itemListElement' => [],
    ];
    $links = $this->breadcrumbManager->build($routeMatch)->getLinks();
    if (!empty($links)) {
      foreach ($links as $key => $item) {
        $breadcrumb_json_data['itemListElement'] = [
          '@type' => 'ListItem',
          'position' => $key,
          'item' => [
            '@id' => $item->getUrl()->toString(),
            'name' => $item->getText(),
          ],
        ];
      }
    }
    $build['breadcrumb_json_data'] = [
      '#type' => 'html_tag',
      '#tag' => 'script',
      '#attributes' => [
        'type' => 'application/ld+json',
      ],
      '#value' => json_encode($breadcrumb_json_data),
    ];

    return $build;
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state): array {
    $form = parent::buildConfigurationForm($form, $form_state);

    $form['column_widths']['#access'] = FALSE;
    $form['column_width']['#access'] = FALSE;
    $form['column_spacing_top']['#access'] = FALSE;
    $form['column_spacing_bottom']['#access'] = FALSE;

    $form['hide_breadcrumbs'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Hide breadcrumbs'),
      '#default_value' => $this->configuration['hide_breadcrumbs'] ?? FALSE,
      '#description' => $this->t('Whether to hide breadcrumbs on this page.'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state): void {
    parent::submitConfigurationForm($form, $form_state);
    $this->configuration['hide_breadcrumbs'] = (bool) $form_state->getValue('hide_breadcrumbs');
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    $configuration = parent::defaultConfiguration();
    $configuration['hide_breadcrumbs'] = FALSE;
    $configuration['column_width'] = 'section--width-full';
    $configuration['column_spacing_top'] = 'section--spacing-top-none';
    $configuration['column_spacing_bottom'] = 'section--spacing-bottom-none';
    return $configuration;
  }

  protected function getEntity(): ?ContentEntityInterface {
    // fetch the available contexts
    $available_contexts = $this->contextRepository->getAvailableContexts();

    // ensure that the contexts have data by getting corresponding runtime contexts
    $available_runtime_contexts = $this->contextRepository->getRuntimeContexts(array_keys($available_contexts));

    $plugin_context_definition = new EntityContextDefinition('entity:node', t('Node'), FALSE);
    $matches = $this->contextHandler()
      ->getMatchingContexts($available_runtime_contexts, $plugin_context_definition);
    $matching_context = reset($matches);
    if (is_null($matching_context->getContextValue())) {
      /** @var SectionStorageInterface $section_storage */
      $section_storage = \Drupal::routeMatch()->getParameter('section_storage');
      if (is_null($section_storage)) {
        return NULL;
      }
      try {
        return $section_storage->getContextValue('entity');
      } catch (ContextException $e) {
        return NULL;
      }
    }
    return $matching_context->getContextValue();
  }

}
