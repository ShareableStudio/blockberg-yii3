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
 * The block editor for a right-to-left language: the same script with the RTL build of the stylesheet.
 * BlockbergInput registers it instead of BlockbergAsset when the editor's locale is RTL (params `rtl`).
 */
final class BlockbergRtlAsset extends AssetBundle
{
    public ?string $basePath = '@assets';

    public ?string $baseUrl = '@assetsUrl';

    public ?string $sourcePath = __DIR__ . '/../../dist';

    public array $css = ['blockberg-rtl.css'];

    public array $js = ['blockberg.min.js'];
}
