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

namespace Blockberg\Yii3;

use Blockberg\Core\Floe\FloeList;
use Blockberg\Core\Media\MediaLimits;

/**
 * The adapter's configuration as the widgets need it, built from the `blockberg/yii3` params in config/di.php.
 *
 * @internal
 */
final class Settings
{
    /**
     * @param array<string, mixed> $editorDefaults default Blockberg.init() options (params `editor`)
     * @param bool|null            $rtl            RTL stylesheets: null follows the editor's `locale` option
     */
    public function __construct(
        public readonly array $editorDefaults = [],
        public readonly MediaLimits $limits = new MediaLimits(),
        public readonly ?bool $rtl = null,
        public readonly FloeList $floes = new FloeList(),
    ) {
    }
}
