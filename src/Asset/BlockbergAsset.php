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

namespace Blockberg\Yii3\Asset;

use Yiisoft\Assets\AssetBundle;

/**
 * The block editor's script and stylesheet, published from the package's `dist/`. BlockbergInput registers it.
 */
final class BlockbergAsset extends AssetBundle
{
    public ?string $basePath = '@assets';

    public ?string $baseUrl = '@assetsUrl';

    public ?string $sourcePath = __DIR__ . '/../../dist';

    public array $css = ['blockberg.css'];

    public array $js = ['blockberg.min.js'];
}
