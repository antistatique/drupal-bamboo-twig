<?php

namespace Drupal\bamboo_twig_test\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Provides a block reading the bamboo_render_block() params from build().
 *
 * Blocks may declare an optional argument on build() to receive the params
 * given to {{ bamboo_render_block('bamboo_twig_test_build_params', {...}) }}.
 */
#[Block(
  id: "bamboo_twig_test_build_params",
  admin_label: new TranslatableMarkup("Bamboo Twig Test: build() params")
)]
class BuildParamsBlock extends BlockBase {

  /**
   * {@inheritdoc}
   *
   * @param array $params
   *   (optional) The params given to bamboo_render_block().
   */
  public function build(array $params = []) {
    return [
      '#markup' => $params['message'] ?? 'no params received',
    ];
  }

}
