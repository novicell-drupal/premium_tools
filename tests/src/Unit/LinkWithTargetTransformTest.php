<?php

namespace Drupal\Tests\premium_tools\Unit;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemInterface;
use Drupal\Core\Field\FieldItemList;
use Drupal\Core\Routing\UrlGeneratorInterface;
use Drupal\Core\Utility\UnroutedUrlAssemblerInterface;
use Drupal\premium_tools\Plugin\Transform\Field\LinkWithTargetTransform;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Routing\Exception\InvalidParameterException;
use Symfony\Component\Routing\Exception\MissingMandatoryParametersException;
use Symfony\Component\Routing\Exception\RouteNotFoundException;

/**
 * Tests that bad stored links cannot interrupt the transformed response.
 *
 * @group premium_tools
 */
#[Group('premium_tools')]
class LinkWithTargetTransformTest extends UnitTestCase {

  /**
   * Valid values retain their title, URL, and target.
   */
  public function testValidLinks(): void {
    $assembler = $this->createMock(UnroutedUrlAssemblerInterface::class);
    $assembler->method('assemble')->willReturn('https://example.com/path?q=1#section');
    $container = new ContainerBuilder();
    $container->set('unrouted_url_assembler', $assembler);
    \Drupal::setContainer($container);

    foreach ([FALSE => '', TRUE => '_blank'] as $blank => $target) {
      $this->assertSame([
        ['title' => 'Example', 'url' => 'https://example.com/path?q=1#section', 'target' => $target],
      ], $this->transform([
        ['uri' => 'https://example.com/path?q=1#section', 'title' => 'Example', 'target_blank' => (bool) $blank],
      ]));
    }
    $this->assertSame([], $this->transform([]));
  }

  /**
   * Malformed stored values are omitted while valid siblings remain intact.
   */
  public function testMalformedLinks(): void {
    $assembler = $this->createMock(UnroutedUrlAssemblerInterface::class);
    $assembler->method('assemble')->willReturn('https://example.com');
    $container = new ContainerBuilder();
    $container->set('unrouted_url_assembler', $assembler);
    \Drupal::setContainer($container);

    foreach (['www.example.com', 'https://', 'internal:broken', 'entity:node/', 'route:'] as $uri) {
      $this->assertSame([], $this->transform([['uri' => $uri]]), $uri);
      $this->assertSame([
        1 => ['url' => 'https://example.com', 'target' => ''],
      ], $this->transform([['uri' => $uri], ['uri' => 'https://example.com']]), $uri);
    }
  }

  /**
   * Failures when generating routed URLs are handled as well as bad URIs.
   */
  public function testUnroutableLinks(): void {
    foreach ([new RouteNotFoundException(), new MissingMandatoryParametersException(), new InvalidParameterException()] as $exception) {
      $generator = $this->createMock(UrlGeneratorInterface::class);
      $generator->method('generateFromRoute')->willThrowException($exception);
      $container = new ContainerBuilder();
      $container->set('url_generator', $generator);
      \Drupal::setContainer($container);
      $this->assertSame([], $this->transform([['uri' => 'route:example.route']]));
    }
  }

  /**
   * Builds a field list and invokes the actual transformer.
   */
  private function transform(array $values): array {
    $items = [];
    foreach ($values as $value) {
      $item = $this->createMock(FieldItemInterface::class);
      $item->method('getValue')->willReturn($value);
      $items[] = $item;
    }
    $list = $this->createMock(FieldItemList::class);
    $list->method('getIterator')->willReturn(new \ArrayIterator($items));
    $transformer = new LinkWithTargetTransform('link_with_target', [], $this->createMock(FieldDefinitionInterface::class), [], '', 'default', []);
    return $transformer->transformElements($list, 'en');
  }

}
