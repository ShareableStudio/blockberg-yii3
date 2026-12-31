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
 * The RTL build of the rendered-content stylesheet (`frontend-rtl.css`). BlockbergContent registers it instead of
 * BlockbergContentAsset when the configured locale is RTL (params `rtl`).
 */
final class BlockbergContentRtlAsset extends AssetBundle
{
    public ?string $basePath = '@assets';

    public ?string $baseUrl = '@assetsUrl';

    public ?string $sourcePath = __DIR__ . '/../../dist';

    public array $css = ['frontend-rtl.css'];
}
