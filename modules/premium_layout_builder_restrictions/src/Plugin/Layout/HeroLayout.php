<?php
namespace Drupal\premium_layout_builder_restrictions\Plugin\Layout;

use Drupal\Component\Plugin\Exception\ContextException;
use Drupal\Core\Breadcrumb\BreadcrumbBuilderInterface;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Plugin\Context\ContextRepositoryInterface;
use Drupal\Core\Routing\RouteMatch;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Routing\Router;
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
 *   },
 *   context_definitions = {
 *     "node" = @ContextDefinition("entity:node", label = @Translation("Node"), required = FALSE)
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
    $this->setDefinedContextValues();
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
   * Set values for the defined contexts of this plugin
   *
   */
  private function setDefinedContextValues() {
    // fetch the available contexts
    $available_contexts = $this->contextRepository->getAvailableContexts();

    // ensure that the contexts have data by getting corresponding runtime contexts
    $available_runtime_contexts = $this->contextRepository->getRuntimeContexts(array_keys($available_contexts));
    $plugin_context_definitions = $this->getContextDefinitions();
    foreach ($plugin_context_definitions as $name => $plugin_context_definition) {

      // identify and fetch the matching runtime context, with the plugin's context definition
      $matches = $this->contextHandler()
        ->getMatchingContexts($available_runtime_contexts, $plugin_context_definition);
      $matching_context = reset($matches);

      // set the value to the plugin's context, from runtime context value
      if ($matching_context) {
        try {
          $this->setContextValue($name, $matching_context->getContextValue());
        } catch (ContextException $e) {

        }
      }
    }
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
    try {
      $entity = $this->getContextValue('node');
    } catch (ContextException $e) {
      return NULL;
    }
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

  /**
   * Returns an entity parameter from a route match object.
   *
   * @param \Drupal\Core\Routing\RouteMatchInterface $route_match
   *   The route match.
   *
   * @return mixed|null
   *   The entity, or null if it's not an entity route.
   */
  protected function getEntityFromRouteMatch(RouteMatchInterface $route_match) {
    $route = $route_match->getRouteObject();
    if (!$route) {
      return NULL;
    }

    $entity_type_id = $this->getEntityTypeFromRoute($route);
    if ($entity_type_id) {
      return $route_match->getParameter($entity_type_id);
    }

    return NULL;
  }

  /**
   * Return the entity type id from a route object.
   *
   * @param \Symfony\Component\Routing\Route $route
   *   The route object.
   *
   * @return string|null
   *   The entity type id, null if it doesn't exist.
   */
  protected function getEntityTypeFromRoute(Route $route): ?string {
    if (!empty($route->getOptions()['parameters'])) {
      foreach ($route->getOptions()['parameters'] as $option) {
        if (isset($option['type']) && strpos($option['type'], 'entity:') === 0) {
          return substr($option['type'], strlen('entity:'));
        }
      }
    }

    return NULL;
  }

}
