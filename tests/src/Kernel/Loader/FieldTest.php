<?php

namespace Drupal\Tests\bamboo_twig\Kernel\Loader;

use Drupal\bamboo_twig_loader\TwigExtension\Loader;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\entity_test\Entity\EntityTest;
use Drupal\KernelTests\KernelTestBase;
use Drupal\user\Entity\Role;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Cover the field loader of the Loader twig Extension.
 *
 * @group bamboo_twig
 * @group bamboo_twig_loader
 */
#[CoversClass(Loader::class)]
#[CoversMethod(Loader::class, 'loadField')]
#[Group('bamboo_twig')]
#[Group('bamboo_twig_loader')]
#[RunTestsInSeparateProcesses]
class FieldTest extends KernelTestBase {

  /**
   * The Bamboo Twig Loader Extension.
   *
   * @var \Drupal\bamboo_twig_loader\TwigExtension\Loader
   */
  protected $loaderExtension;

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

    $this->loaderExtension = $this->container->get('bamboo_twig_loader.twig.loader');
  }

  /**
   * Cover {{ bamboo_load_field('name', 'entity_test', 1) }}.
   */
  public function testLoadFieldOnContentEntity(): void {
    $entity = EntityTest::create(['name' => 'Lorem ipsum']);
    $entity->save();

    $field = $this->loaderExtension->loadField('name', 'entity_test', $entity->id());
    $this->assertInstanceOf(FieldItemListInterface::class, $field);
    $this->assertSame('Lorem ipsum', $field->value);
  }

  /**
   * Cover {{ bamboo_load_field('label', 'user_role', 'editor') }}.
   *
   * Config entities have no fields, the function must not crash on them.
   */
  public function testLoadFieldOnConfigEntity(): void {
    Role::create(['id' => 'editor', 'label' => 'Editor'])->save();

    $this->assertNull($this->loaderExtension->loadField('label', 'user_role', 'editor'));
  }

}
