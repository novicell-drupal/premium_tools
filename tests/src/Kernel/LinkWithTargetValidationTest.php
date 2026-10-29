<?php

namespace Drupal\Tests\premium_tools\Kernel;

use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\Routing\RouteProviderInterface;
use Drupal\Core\Session\UserSession;
use Drupal\KernelTests\KernelTestBase;
use Drupal\link\LinkItemInterface;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Route;

/**
 * Tests validation through the discovered field plugin and Typed Data API.
 *
 * @group premium_tools
 */
#[Group('premium_tools')]
class LinkWithTargetValidationTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'field', 'link', 'premium_tools'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->container->get('current_user')->setAccount(new UserSession([
      'uid' => 1,
      'roles' => ['authenticated'],
    ]));
  }

  /**
   * Invalid links produce field errors instead of being accepted.
   */
  public function testInvalidLinks(): void {
    $definition = BaseFieldDefinition::create('link_with_target');
    foreach (['www.example.com', 'https://', 'internal:broken', 'entity:node/', 'route:', 'javascript:alert(1)'] as $uri) {
      $item = $this->container->get('typed_data_manager')->create($definition->getItemDefinition(), [
        'uri' => $uri,
        'target_blank' => FALSE,
      ]);
      $violations = $item->validate();
      $this->assertGreaterThan(0, $violations->count(), $uri);
      $this->assertSame('uri', $violations[0]->getPropertyPath(), $uri);
    }
  }

  /**
   * Valid links and optional empty links retain normal Drupal behavior.
   */
  public function testValidLinks(): void {
    $definition = BaseFieldDefinition::create('link_with_target');
    foreach (['https://example.com/path?query=value#section', 'mailto:editor@example.com', 'tel:+4512345678', 'base:example', ''] as $uri) {
      $item = $this->container->get('typed_data_manager')->create($definition->getItemDefinition(), [
        'uri' => $uri,
        'target_blank' => TRUE,
      ]);
      $this->assertCount(0, $item->validate(), $uri);
    }
  }

  /**
   * The allowed link type setting is enforced for the custom field.
   */
  public function testLinkTypeRestrictions(): void {
    $definition = BaseFieldDefinition::create('link_with_target')
      ->setSetting('link_type', LinkItemInterface::LINK_INTERNAL);
    $item = $this->container->get('typed_data_manager')->create($definition->getItemDefinition(), [
      'uri' => 'https://example.com',
      'target_blank' => FALSE,
    ]);
    $this->assertGreaterThan(0, $item->validate()->count());

    $definition->setSetting('link_type', LinkItemInterface::LINK_EXTERNAL);
    $item->setValue(['uri' => 'base:example', 'target_blank' => FALSE]);
    $this->assertGreaterThan(0, $item->validate()->count());
  }

  /**
   * Missing routes and route parameters are rejected during validation.
   */
  public function testUnroutableLinks(): void {
    $provider = $this->createMock(RouteProviderInterface::class);
    $provider->method('getRouteByName')->willReturnCallback(static function ($name) {
      if ($name === 'premium_tools.missing') {
        throw new RouteNotFoundException();
      }
      return new Route('/example/{id}');
    });
    $this->container->set('router.route_provider', $provider);

    $definition = BaseFieldDefinition::create('link_with_target');
    foreach (['route:premium_tools.missing', 'route:premium_tools.example'] as $uri) {
      $item = $this->container->get('typed_data_manager')->create($definition->getItemDefinition(), [
        'uri' => $uri,
        'target_blank' => FALSE,
      ]);
      $this->assertGreaterThan(0, $item->validate()->count(), $uri);
    }
  }

}
