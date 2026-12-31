<?php

/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

declare(strict_types=1);

namespace Blockberg\Yii3\Widget;

use Blockberg\Core\Asset\TextDirection;
use Blockberg\Yii3\Asset\BlockbergContentAsset;
use Blockberg\Yii3\Asset\BlockbergContentRtlAsset;
use Blockberg\Yii3\ContentRenderer;
use Blockberg\Yii3\Settings;
use Yiisoft\Assets\AssetManager;
use Yiisoft\Widget\Widget;

/**
 * Saved block content rendered for a page: `<?= BlockbergContent::widget()->content($post->content) ?>`.
 *
 * Outputs core's rendering inside `<div class="blockberg-content">` (cleaned by the configured sanitizer, if
 * any) and registers frontend.css (frontend-rtl.css for an RTL locale, params `rtl`) with the AssetManager. Empty
 * content renders as an empty string.
 */
final class BlockbergContent extends Widget
{
    private ?string $content = null;

    public function __construct(
        private readonly ContentRenderer $renderer,
        private readonly AssetManager $assetManager,
        private readonly Settings $settings = new Settings(),
    ) {
    }

    public function content(string|\Stringable|null $markup): self
    {
        $new = clone $this;
        $new->content = $markup === null ? null : (string) $markup;

        return $new;
    }

    public function render(): string
    {
        $html = $this->renderer->render($this->content);
        if ($html !== '') {
            $locale = $this->settings->editorDefaults['locale'] ?? null;
            $rtl = TextDirection::resolve($this->settings->rtl, is_string($locale) ? $locale : null);
            $this->assetManager->register($rtl ? BlockbergContentRtlAsset::class : BlockbergContentAsset::class);
        }

        return $html;
    }
}
