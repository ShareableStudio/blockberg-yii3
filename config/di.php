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

use Blockberg\Core\Media\MediaLimits;
use Blockberg\Core\Media\MediaStorageInterface;
use Blockberg\Core\Media\MediaValidator;
use Blockberg\Core\Floe\FloeList;
use Blockberg\Core\Registry\BlockRegistry;
use Blockberg\Yii3\ContentRenderer;
use Blockberg\Yii3\Settings;
use Blockberg\Yii3\Storage\YiiMediaStorage;
use Yiisoft\Definitions\DynamicReference;
use Yiisoft\Definitions\Reference;
use Yiisoft\Definitions\ReferencesArray;

/** @var array $params */

$blockberg = $params['blockberg/yii3'];
$media = $blockberg['media'];

if (!is_array($blockberg['editor'])) {
    throw new InvalidArgumentException(sprintf(
        'Params blockberg/yii3.editor must be an array of Blockberg.init() options, got %s.',
        get_debug_type($blockberg['editor']),
    ));
}

if ($blockberg['rtl'] !== null && !is_bool($blockberg['rtl'])) {
    throw new InvalidArgumentException(sprintf(
        'Params blockberg/yii3.rtl must be true, false or null, got %s.',
        get_debug_type($blockberg['rtl']),
    ));
}

$mimeTypes = $media['allowedMimeTypes'];
// Any integer key means a list item (an app's list merged into the default map), which would be ignored.
if (!is_array($mimeTypes) || array_filter(array_keys($mimeTypes), 'is_int') !== []) {
    throw new InvalidArgumentException(
        'Params blockberg/yii3.media.allowedMimeTypes must be a map of MIME type => bool, e.g. [\'image/png\' => true].',
    );
}
$allowedMimeTypes = array_keys(array_filter($mimeTypes, static fn (mixed $allowed): bool => $allowed === true));

return [
    // Media: the core validator with the configured limits, and the local storage. Apps replace the storage by
    // defining MediaStorageInterface in their own config.
    MediaLimits::class => [
        '__construct()' => [
            'allowedMimeTypes' => $allowedMimeTypes,
            'maxSize' => (int) $media['maxUploadSize'],
            'maxWidth' => $media['maxWidth'] === null ? null : (int) $media['maxWidth'],
            'maxHeight' => $media['maxHeight'] === null ? null : (int) $media['maxHeight'],
        ],
    ],
    MediaValidator::class => [
        '__construct()' => ['limits' => Reference::to(MediaLimits::class)],
    ],
    MediaStorageInterface::class => [
        'class' => YiiMediaStorage::class,
        '__construct()' => [
            'directory' => $media['directory'],
            'url' => $media['url'],
        ],
    ],

    // Widgets: the settings BlockbergInput reads its defaults from.
    Settings::class => [
        '__construct()' => [
            'editorDefaults' => $blockberg['editor'],
            'limits' => Reference::to(MediaLimits::class),
            'rtl' => $blockberg['rtl'],
            'floes' => Reference::to(FloeList::class),
        ],
    ],

    // Floes: made by the container.
    FloeList::class => [
        '__construct()' => ['floes' => ReferencesArray::from($blockberg['floes'])],
    ],

    // Rendering: core's renderer with the blocks of the Floes and the configured sanitizer.
    ContentRenderer::class => [
        '__construct()' => [
            'sanitizer' => $blockberg['sanitizer'] === null ? null : Reference::to($blockberg['sanitizer']),
            'registry' => DynamicReference::to(static fn (FloeList $floes): BlockRegistry => $floes->registry()),
        ],
    ],
];
