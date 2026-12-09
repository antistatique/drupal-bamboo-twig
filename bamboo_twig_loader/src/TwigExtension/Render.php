<?php

namespace Drupal\bamboo_twig_loader\TwigExtension;

use Drupal\bamboo_twig\TwigExtension\TwigExtensionBase;
use Drupal\Core\Block\TitleBlockPluginInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\FieldableEntityInterface;
use Drupal\Core\Entity\RevisionableStorageInterface;
use Drupal\Core\Plugin\ContextAwarePluginInterface;
use Drupal\Core\Routing\RouteObjectInterface;
use Drupal\Core\TypedData\TranslatableInterface;
use Drupal\views\Views;
use Twig\TwigFunction;

/**
 * Provides some renderer as Twig Extensions.
 */
class Render extends TwigExtensionBase {

  /**
   * List of all Twig functions.
   */
  public function getFunctions(): array {
    return [
      new TwigFunction('bamboo_render_block', $this->renderBlock(...), ['is_safe' => ['html']]),
      new TwigFunction('bamboo_render_form', $this->renderForm(...), ['is_safe' => ['html']]),
      new TwigFunction('bamboo_render_entity', $this->renderEntity(...), ['is_safe' => ['html']]),
      new TwigFunction('bamboo_render_entity_revision', $this->renderEntityRevision(...), ['is_safe' => ['html']]),
      new TwigFunction('bamboo_render_region', $this->renderRegion(...), ['is_safe' => ['html']]),
      new TwigFunction('bamboo_render_field', $this->renderField(...), ['is_safe' => ['html']]),
      new TwigFunction('bamboo_render_image', $this->renderImage(...), ['is_safe' => ['html']]),
      new TwigFunction('bamboo_render_image_style', $this->renderImageStyle(...), ['is_safe' => ['html']]),
      new TwigFunction('bamboo_render_menu', $this->renderMenu(...), ['is_safe' => ['html']]),
      new TwigFunction('bamboo_render_views', $this->renderViews(...)),
    ];
  }

  /**
   * Unique identifier for this Twig extension.
   */
  public function getName() {
    return 'bamboo_twig_loader.twig.render';
  }

  /**
   * Load a given block with or without parameters.
   *
   * @param string $block_id
   *   The ID of the block to render.
   * @param array $params
   *   (optional) An array of parameters passed to the block.
   * @param bool $wrapper
   *   (Optional) Whether it use block template for rendering.
   *
   * @return null|array
   *   A render array for the block or NULL if the block does not exist.
   */
  public function renderBlock($block_id, array $params = [], $wrapper = FALSE) {
    /** @var \Drupal\Core\Block\BlockPluginInterface $plugin */
    $plugin = $this->getPluginManagerBlock()->createInstance($block_id, $params);

    // Inject runtime contexts.
    if ($plugin instanceof ContextAwarePluginInterface) {
      $contexts = $this->getContextRepository()->getRuntimeContexts($plugin->getContextMapping());
      $this->getContextHandler()->applyContextMapping($plugin, $contexts);
    }

    if (!$wrapper) {
      return $plugin->build($params);
    }

    return [
      '#theme' => 'block',
      '#attributes' => [],
      '#contextual_links' => [],
      '#configuration' => $plugin->getConfiguration(),
      '#plugin_id' => $plugin->getPluginId(),
      '#base_plugin_id' => $plugin->getBaseId(),
      '#derivative_plugin_id' => $plugin->getDerivativeId(),
      'content' => $plugin->build($params),
    ];
  }

  /**
   * Load a given form with or without parameters.
   *
   * @param string $module
   *   The module name where the form below.
   * @param string $form
   *   The form class name.
   * @param mixed $params
   *   (optional) Parameters passed to the form.
   *
   * @return null|array
   *   A render array for the form or NULL if the form does not exist.
   */
  public function renderForm($module, $form, $params = NULL) {
    return $this->getFormBuilder()->getForm('Drupal\\' . $module . '\\Form\\' . $form, $params);
  }

  /**
   * Returns the render array for an entity.
   *
   * @param string $entity_type
   *   The entity type.
   * @param mixed $id
   *   (optional) The ID of the entity to render.
   * @param string $view_mode
   *   (optional) The view mode that should be used to render the entity,
   *   defaults to "default" which is the only one always render cached.
   * @param string $langcode
   *   (optional) For which language the entity should be rendered, defaults to
   *   the current content language.
   *
   * @return null|array
   *   A render array for the entity or NULL if the entity does not exist.
   */
  public function renderEntity($entity_type, $id = NULL, $view_mode = 'default', $langcode = NULL) {
    // Lazy load the entity type manager only when needed.
    $entityTypeManager = $this->getEntityTypeManager();

    $entity = $id ?
      $entityTypeManager->getStorage($entity_type)->load($id) :
      $this->getCurrentRouteMatch()->getParameter($entity_type);

    if (!$entity) {
      return NULL;
    }

    // Load the entity view using the current content language.
    if (!$langcode) {
      $langcode = $this->getLanguageManager()->getCurrentLanguage()->getId();
    }

    $render_controller = $entityTypeManager->getViewBuilder($entity_type);
    // An empty view mode is never render cached, fallback on the default one.
    return $render_controller->view($entity, $view_mode ?: 'default', $langcode);
  }

  /**
   * Returns the render array for an entity revision.
   *
   * @param string $entity_type
   *   The entity type.
   * @param mixed $revision_id
   *   (optional) The revision ID of the entity to render.
   * @param string $view_mode
   *   (optional) The view mode that should be used to render the entity,
   *   defaults to "default" which is the only one always render cached.
   * @param string $langcode
   *   (optional) For which language the entity should be rendered, defaults to
   *   the current content language.
   *
   * @return null|array
   *   A render array for the entity revision or NULL if the revision does not
   *   exists.
   */
  public function renderEntityRevision($entity_type, $revision_id = NULL, $view_mode = 'default', $langcode = NULL) {
    $storage = $this->getEntityTypeManager()->getStorage($entity_type);

    if (!$storage instanceof RevisionableStorageInterface) {
      return NULL;
    }

    $revision = $revision_id ?
      $storage->loadRevision($revision_id) :
      $this->getCurrentRouteMatch()->getParameter($entity_type . '_revision');

    if (!$revision instanceof EntityInterface) {
      return NULL;
    }

    // Load the entity view using the current content language.
    if (!$langcode) {
      $langcode = $this->getLanguageManager()->getCurrentLanguage()->getId();
    }

    $render_controller = $this->getEntityTypeManager()->getViewBuilder($entity_type);
    // An empty view mode is never render cached, fallback on the default one.
    return $render_controller->view($revision, $view_mode ?: 'default', $langcode);
  }

  /**
   * Returns the render array for an image style.
   *
   * @param int|string $id
   *   The image File ID of the entity to render.
   * @param string $style
   *   The image style.
   * @param string|null $alt
   *   An optional image alternative text to be used.
   *
   * @return array|null
   *   A render array for the image style or NULL if the image does not exist.
   */
  public function renderImage($id, $style, $alt = NULL) {
    $file = $this->getFileStorage()->load($id);

    // Check the entity exist.
    if (!$file) {
      return NULL;
    }

    return [
      '#theme' => 'image_style',
      '#style_name' => $style,
      '#uri' => $file->getFileUri(),
      '#alt' => $alt,
    ];
  }

  /**
   * Returns the URL of this image derivative for an original image path or URI.
   *
   * @param string $path
   *   The path or URI to the original image.
   * @param string $style
   *   The image style.
   * @param bool $preprocess
   *   Bypass the standard Drupal process to pre-generate the image style.
   *
   * @return string|null
   *   The absolute URL where a style image can be downloaded, suitable for use
   *   in an <img> tag.
   *   Requesting the URL will cause the image to be created. Excepted when
   *   preprocess is enabled, the image will already be available on the fso.
   */
  public function renderImageStyle($path, $style, $preprocess = FALSE) {
    $image_style = $this->getImageStyleStorage()->load($style);

    // Assert the requested style exist, otherwise return null.
    if (!$image_style) {
      return NULL;
    }

    // From an uri or path retrieve an image object.
    $image = $this->getImageFactory()->get($path);

    // Lazy load the fso.
    $fso = $this->getFileSystemObject();

    // Assert the image exist on the file system.
    $image_path = $fso->realpath($image->getSource());

    if (!is_file($image_path)) {
      return NULL;
    }

    // When user want to preprocess the derivated instead of waiting first
    // HTTP call.
    if ($preprocess) {
      /** @var \Drupal\Core\StreamWrapper\StreamWrapperManagerInterface $stream_wrapper_manager */
      $stream_wrapper_manager = $this->getStreamWrapperManager();

      $image_style_uri = $image_style->buildUri($path);

      // Assert the image style doesn't already exist.
      $image_style_path = $fso->realpath($image_style_uri);
      if (!is_file($image_style_path)) {
        // createDerivative need an URI so transform none uri.
        if ($stream_wrapper_manager->isValidUri($path)) {
          $image_uri = $path;
        }
        else {
          $path_uri = $this->getConfigFactory()->get('system.file')->get('default_scheme') . '://' . $path;
          $image_uri = $this->getStreamWrapperManager()->normalizeUri($path_uri);
        }

        // Create the new image derivative.
        $image_style->createDerivative($image_uri, $image_style_uri);

        return $this->getFileUrlGenerator()->generateAbsoluteString($image_style_uri);
      }
    }

    return $image_style->buildUrl($path);

  }

  /**
   * Builds the render array of a given region.
   *
   * @param string $region
   *   The region to build.
   * @param string $theme
   *   (optional) The name of the theme to load the region. If it is not
   *   provided then default theme will be used.
   *
   * @return array
   *   A render array to display the region content.
   */
  public function renderRegion($region, $theme = NULL) {
    $blocks = $this->getBlockStorage()->loadByProperties([
      'region' => $region,
      'theme'  => $theme ?: $this->getConfigFactory()->get('system.theme')->get('default'),
    ]);

    $view_builder = $this->getEntityTypeManager()->getViewBuilder('block');

    $build = [];
    $cacheability = new CacheableMetadata();
    /** @var \Drupal\block\BlockInterface[] $blocks */
    foreach ($blocks as $id => $block) {
      // Respect the block status & visibility as done by the Block Repository.
      // @see \Drupal\block\BlockRepository::getVisibleBlocksPerRegion()
      $access = $block->access('view', NULL, TRUE);
      $cacheability->addCacheableDependency($access);
      if (!$access->isAllowed()) {
        continue;
      }

      $block_plugin = $block->getPlugin();
      if ($block_plugin instanceof TitleBlockPluginInterface) {
        $request = $this->getRequestStack()->getCurrentRequest();
        $route = $request->attributes->get(RouteObjectInterface::ROUTE_OBJECT);
        if ($route) {
          $block_plugin->setTitle($this->getTitleResolver()->getTitle($request, $route));
        }
      }
      $build[$id] = $view_builder->view($block);
    }

    // Denied blocks must also vary the region, eg. by user roles or route.
    $cacheability->applyTo($build);

    return $build;
  }

  /**
   * Returns the render array for a single entity field.
   *
   * @param string $field_name
   *   The field name.
   * @param string $entity_type
   *   The entity type.
   * @param mixed $id
   *   (optional) The ID of the entity to render.
   * @param string $langcode
   *   (optional) Language code to load translation.
   * @param string $formatter
   *   (optional) The formatter that should be used to render the field.
   *   Eg. 'text' for textfield or 'url' for linkfield.
   *
   * @return null|array
   *   A render array for the field or NULL if the value does not exist.
   */
  public function renderField($field_name, $entity_type, $id = NULL, $langcode = NULL, $formatter = NULL) {
    $entity = $id ?
        $this->getEntityTypeManager()->getStorage($entity_type)->load($id) :
        $this->getCurrentRouteMatch()->getParameter($entity_type);

    // Only fieldable entities (eg. not config entities) have fields.
    if (!$entity instanceof FieldableEntityInterface) {
      return NULL;
    }

    // Ensure the entity has the requested field.
    if (!$entity->hasField($field_name)) {
      return NULL;
    }

    // Do not continue if the field is empty.
    if ($entity->get($field_name)->isEmpty()) {
      return NULL;
    }

    if ($langcode && $entity instanceof TranslatableInterface && $entity->hasTranslation($langcode)) {
      $entity = $entity->getTranslation($langcode);
    }

    $display_options = ['label' => 'hidden'];
    if (!is_null($formatter)) {
      $display_options['type'] = $formatter;
    }
    else {
      // We don't have the formatter view display and should fallback on
      // the default formatter.
      $field_type_definition = $this->getFieldTypeManager()->getDefinition($entity->getFieldDefinition($field_name)->getType());
      $display_options['type'] = $field_type_definition['default_formatter'];
    }

    return $entity->get($field_name)->view($display_options);
  }

  /**
   * Returns the render array for Drupal menu.
   *
   * @param string $menu_name
   *   The name of the menu.
   * @param int $level
   *   (optional) Initial menu level.
   * @param int $depth
   *   (optional) Maximum number of menu levels to display.
   *
   * @return array
   *   A render array for the menu.
   */
  public function renderMenu($menu_name, $level = 1, $depth = 0) {
    // Lazy load the entity type manager only when needed.
    $menuLinkTree = $this->getMenuLinkTree();

    $parameters = $menuLinkTree->getCurrentRouteMenuTreeParameters($menu_name);

    // Adjust the menu tree parameters based on the block's configuration.
    $parameters->setMinDepth($level);

    // When the depth is configured to zero, there is no depth limit. When depth
    // is non-zero, it indicates the number of levels that must be displayed.
    // Hence this is a relative depth that we must convert to an actual
    // (absolute) depth, that may never exceed the maximum depth.
    if ($depth > 0) {
      $parameters->setMaxDepth(min($level + $depth - 1, $menuLinkTree->maxDepth()));
    }

    $parameters->onlyEnabledLinks();
    $parameters->expandedParents = [];

    $tree = $menuLinkTree->load($menu_name, $parameters);
    $manipulators = [
      ['callable' => 'menu.default_tree_manipulators:checkAccess'],
      ['callable' => 'menu.default_tree_manipulators:generateIndexAndSort'],
    ];
    $tree = $menuLinkTree->transform($tree, $manipulators);

    return $menuLinkTree->build($tree);
  }

  /**
   * Returns the render array of a given view display.
   *
   * Replaces the deprecated views_embed_view(), as recommended by Drupal core.
   *
   * @param string $name
   *   The name of the view to embed.
   * @param string $display_id
   *   (optional) The display id to embed. Defaults to 'default'.
   * @param mixed ...$args
   *   (optional) Any additional parameters will be passed as arguments.
   *
   * @return array|null
   *   A render array for the view or NULL if the view does not exist or the
   *   current user is not allowed to see it.
   *
   * @see https://www.drupal.org/node/3572594
   */
  public function renderViews($name, $display_id = 'default', ...$args) {
    $view = Views::getView($name);
    if (!$view || !$view->access($display_id)) {
      return NULL;
    }

    return [
      '#type' => 'view',
      '#name' => $name,
      '#display_id' => $display_id,
      '#arguments' => $args,
    ];
  }

}
