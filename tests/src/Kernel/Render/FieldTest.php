<?php

namespace Drupal\Tests\bamboo_twig\Kernel\Render;

use Drupal\bamboo_twig_loader\TwigExtension\Render;
use Drupal\entity_test\Entity\EntityTest;
use Drupal\KernelTests\KernelTestBase;
use Drupal\user\Entity\Role;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the field render arrays of Render twig functions.
 *
 * @group bamboo_twig
 * @group bamboo_twig_render
 */
#[CoversClass(Render::class)]
#[CoversMethod(Render::class, 'renderField')]
#[Group('bamboo_twig')]
#[Group('bamboo_twig_render')]
#[RunTestsInSeparateProcesses]
class FieldTest extends KernelTestBase {

  /**
   * The Bamboo Twig Render extension.
   *
   * @var \Drupal\bamboo_twig_loader\TwigExtension\Render
   */
  protected $renderExtension;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'entity_test',
    'bamboo_twig',
    'bamboo_twig_loader',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('entity_test');

    $this->renderExtension = $this->container->get('bamboo_twig_loader.twig.render');
  }

  /**
   * Cover {{ bamboo_render_field('name', 'entity_test', 1) }}.
   */
  public function testRenderFieldOnContentEntity(): void {
    $entity = EntityTest::create(['name' => 'Lorem ipsum']);
    $entity->save();

    $build = $this->renderExtension->renderField('name', 'entity_test', $entity->id());
    $this->assertIsArray($build);
    $this->assertSame('name', $build['#field_name']);
  }

  /**
   * Cover {{ bamboo_render_field('label', 'user_role', 'editor') }}.
   *
   * Config entities have no fields, the function must not crash on them.
   */
  public function testRenderFieldOnConfigEntity(): void {
    Role::create(['id' => 'editor', 'label' => 'Editor'])->save();

    $this->assertNull($this->renderExtension->renderField('label', 'user_role', 'editor'));
  }

}
