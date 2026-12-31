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
 * The stylesheet for rendered content (`frontend.css`, scoped to `.blockberg-content`). BlockbergContent
 * registers it.
 */
final class BlockbergContentAsset extends AssetBundle
{
    public ?string $basePath = '@assets';

    public ?string $baseUrl = '@assetsUrl';

    public ?string $sourcePath = __DIR__ . '/../../dist';

    // Same source as BlockbergAsset, so both bundles share one published directory.
    public array $css = ['frontend.css'];
}
