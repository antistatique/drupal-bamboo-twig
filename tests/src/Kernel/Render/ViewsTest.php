<?php

namespace Drupal\Tests\bamboo_twig\Kernel\Render;

use Drupal\bamboo_twig_loader\TwigExtension\Render;
use Drupal\Tests\views\Kernel\ViewsKernelTestBase;
use Drupal\views\Entity\View;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Twig\TwigFunction;

/**
 * Cover the Render twig Extension for views rendering.
 *
 * @group bamboo_twig
 * @group bamboo_twig_render
 */
#[CoversClass(Render::class)]
#[Group('bamboo_twig')]
#[Group('bamboo_twig_render')]
#[RunTestsInSeparateProcesses]
class ViewsTest extends ViewsKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'bamboo_twig',
    'bamboo_twig_loader',
  ];

  /**
   * Views used by this test.
   *
   * @var string[]
   */
  public static $testViews = ['test_view'];

  /**
   * The PHP callable behind the bamboo_render_views() Twig function.
   *
   * @var callable
   */
  protected $renderViews;

  /**
   * {@inheritdoc}
   */
  protected function setUp($import_test_views = TRUE): void {
    parent::setUp($import_test_views);

    /** @var \Drupal\bamboo_twig_loader\TwigExtension\Render $render_extension */
    $render_extension = $this->container->get('bamboo_twig_loader.twig.render');
    $functions = array_filter($render_extension->getFunctions(), static fn (TwigFunction $function) => $function->getName() === 'bamboo_render_views');
    $this->renderViews = reset($functions)->getCallable();
  }

  /**
   * Cover the usage of {{ bamboo_render_views('test_view', 'default') }}.
   */
  public function testRenderViews() {
    $build = ($this->renderViews)('test_view', 'default');

    $this->assertSame('view', $build['#type']);
    $this->assertSame('test_view', $build['#name']);
    $this->assertSame('default', $build['#display_id']);
    $this->assertSame([], $build['#arguments']);
  }

  /**
   * Cover the usage of {{ bamboo_render_views('test_view') }}.
   */
  public function testRenderViewsDefaultDisplay() {
    $build = ($this->renderViews)('test_view');

    $this->assertSame('default', $build['#display_id']);
  }

  /**
   * Cover {{ bamboo_render_views('test_view', 'default', 1, 'foo') }}.
   */
  public function testRenderViewsArguments() {
    $build = ($this->renderViews)('test_view', 'default', 1, 'foo');

    $this->assertSame([1, 'foo'], $build['#arguments']);
  }

  /**
   * Cover the usage of {{ bamboo_render_views('unknown_view') }}.
   */
  public function testRenderViewsUnknownView() {
    $this->assertNull(($this->renderViews)('unknown_view', 'default'));
  }

  /**
   * Cover the rendering of a view the current user is not allowed to see.
   */
  public function testRenderViewsAccessDenied() {
    $view = View::load('test_view');
    $display = &$view->getDisplay('default');
    $display['display_options']['access'] = [
      'type' => 'perm',
      'options' => ['perm' => 'administer views'],
    ];
    $view->save();

    $this->assertNull(($this->renderViews)('test_view', 'default'));
  }

}
