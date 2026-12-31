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
use Blockberg\Yii3\Asset\BlockbergAsset;
use Blockberg\Yii3\Asset\BlockbergRtlAsset;
use Blockberg\Yii3\Settings;
use Yiisoft\Assets\AssetManager;
use Yiisoft\Csrf\CsrfMiddleware;
use Yiisoft\Csrf\CsrfTokenInterface;
use Yiisoft\Html\Html;
use Yiisoft\Router\RouteNotFoundException;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Widget\Widget;

/**
 * The block editor as a form field:
 * `BlockbergInput::widget()->name('Post[content]')->value($post->content)->editorOptions(['locale' => 'de'])`.
 *
 * Renders a textarea holding the serialized blocks and starts Blockberg.init() on it. Init options are the
 * widget's defaults (upload URL, CSRF header, upload limits), then the `editor` params, then editorOptions()
 * (later wins). The editor's script and stylesheet are registered with the AssetManager, so the layout must
 * output the asset manager's files (as yiisoft/app's layout does).
 */
final class BlockbergInput extends Widget
{
    private string $name = '';
    private string $value = '';
    private ?string $id = null;
    /** @var array<string, mixed> */
    private array $attributes = [];
    /** @var array<string, mixed> */
    private array $editorOptions = [];

    public function __construct(
        private readonly Settings $settings,
        private readonly AssetManager $assetManager,
        private readonly ?UrlGeneratorInterface $urlGenerator = null,
        private readonly ?CsrfTokenInterface $csrfToken = null,
    ) {
    }

    public function name(string $name): self
    {
        $new = clone $this;
        $new->name = $name;

        return $new;
    }

    public function value(string|\Stringable|null $value): self
    {
        $new = clone $this;
        $new->value = (string) $value;

        return $new;
    }

    public function id(string $id): self
    {
        $new = clone $this;
        $new->id = $id;

        return $new;
    }

    /**
     * Extra HTML attributes of the textarea (`class`, `data-*` …).
     *
     * @param array<string, mixed> $attributes
     */
    public function attributes(array $attributes): self
    {
        $new = clone $this;
        $new->attributes = $attributes;

        return $new;
    }

    /**
     * Blockberg.init() options for this field, over the defaults and the `editor` params.
     *
     * @param array<string, mixed> $options
     */
    public function editorOptions(array $options): self
    {
        $new = clone $this;
        $new->editorOptions = $options;

        return $new;
    }

    public function render(): string
    {
        if ($this->name === '') {
            throw new \LogicException('BlockbergInput needs a field name: call name() before rendering.');
        }

        $id = $this->id ?? self::idFromName($this->name);
        $flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES
            | JSON_THROW_ON_ERROR;
        $options = array_merge($this->defaults(), $this->settings->editorDefaults, $this->editorOptions);

        $locale = is_string($options['locale'] ?? null) ? $options['locale'] : null;
        $this->assetManager->register(
            TextDirection::resolve($this->settings->rtl, $locale) ? BlockbergRtlAsset::class : BlockbergAsset::class,
        );

        // The newline after <textarea> is dropped by HTML parsers; it keeps a leading newline of the value.
        $textarea = '<textarea' . Html::renderTagAttributes(['id' => $id, 'name' => $this->name] + $this->attributes)
            . ">\n" . Html::encode($this->value) . '</textarea>';

        return $textarea . "\n<script>\n(function () {\n"
            . "    var start = function () {\n"
            . '        window.Blockberg.init(document.getElementById(' . json_encode($id, $flags) . '), '
            . json_encode((object) $options, $flags) . ");\n"
            . "    };\n"
            . "    if (document.readyState === 'loading') {\n"
            . "        document.addEventListener('DOMContentLoaded', start);\n"
            . "    } else {\n"
            . "        start();\n"
            . "    }\n"
            . "})();\n</script>";
    }

    /**
     * @return array<string, mixed>
     */
    private function defaults(): array
    {
        $defaults = [];
        $uploadUrl = $this->uploadUrl();
        if ($uploadUrl !== null) {
            $defaults['uploadUrl'] = $uploadUrl;
        }
        if ($this->csrfToken !== null) {
            $defaults['csrf'] = ['header' => CsrfMiddleware::HEADER_NAME, 'token' => $this->csrfToken->getValue()];
        }
        $defaults['maxUploadSize'] = $this->settings->limits->maxSize;
        $defaults['allowedMimeTypes'] = $this->settings->limits->allowedMimeTypes;
        $floes = $this->settings->floes->editorScripts();
        if ($floes !== []) {
            $defaults['floes'] = $floes;
        }

        return $defaults;
    }

    /**
     * The upload route exists when the package's routes are loaded (config plugin `routes` group).
     */
    private function uploadUrl(): ?string
    {
        if ($this->urlGenerator === null) {
            return null;
        }

        try {
            return $this->urlGenerator->generate('blockberg/media');
        } catch (RouteNotFoundException) {
            return null;
        }
    }

    /**
     * "Post[content]" becomes "blockberg-Post-content-1a2b3c4d": a valid id, unique even when two fields share a
     * name, without per-request static state.
     */
    private static function idFromName(string $name): string
    {
        $slug = trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', $name), '-');

        return 'blockberg-' . ($slug === '' ? '' : $slug . '-') . bin2hex(random_bytes(4));
    }
}
