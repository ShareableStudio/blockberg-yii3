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
use Blockberg\Yii3\Action\DenyUploads;
use Yiisoft\Csrf\CsrfTokenMiddleware;

// Blockberg for Yii3. Override any key in the app's params: ['blockberg/yii3' => ['media' => [...]]].
// yiisoft/config merges params recursively and appends list items, so the settings an app must be able to
// narrow are maps: set a key to null (middlewares) or false (MIME types) to switch it off.

return [
    'blockberg/yii3' => [
        // The media upload endpoint: POST {prefix}/media, route name "blockberg/media". The middlewares run before
        // the upload, in key order: first CSRF (the editor sends the X-CSRF-Token header), then "auth", which refuses
        // everybody until the app puts its authentication middleware there, e.g.
        // 'middlewares' => ['auth' => Authentication::class].
        'route' => [
            'prefix' => '/blockberg',
            'middlewares' => [
                'csrf' => CsrfTokenMiddleware::class,
                'auth' => DenyUploads::class,
            ],
        ],

        // Where uploads are stored (a local directory) and the URL it is served at. Aliases are resolved.
        'media' => [
            'directory' => '@public/uploads/blockberg',
            'url' => '@baseUrl/uploads/blockberg',
            'maxUploadSize' => MediaLimits::DEFAULT_MAX_SIZE,
            // MIME type => allowed. Add a type with true, switch a default off with false.
            'allowedMimeTypes' => array_fill_keys(MediaLimits::DEFAULT_MIME_TYPES, true),
            'maxWidth' => MediaLimits::DEFAULT_MAX_DIMENSION,
            'maxHeight' => MediaLimits::DEFAULT_MAX_DIMENSION,
        ],

        // Optional container id of a Blockberg\Core\Renderer\SanitizerInterface, applied by BlockbergContent.
        // See docs/output-safety.md.
        'sanitizer' => null,

        // Floes: container ids (class names) of Blockberg\Core\Floe\FloeInterface. They add blocks to the editor and
        // render them. See docs/floes.md.
        'floes' => [],

        // Right-to-left stylesheets (blockberg-rtl.css, frontend-rtl.css): null follows the `locale` of the editor
        // options (ar, he, fa, ur …); true or false force them.
        'rtl' => null,

        // Default options for Blockberg.init() in every BlockbergInput, e.g. ['locale' => 'de', 'blocks' => [...]].
        // 'mediaLibrary' => '/blockberg-media' adds the files of blockberg/media-yii3 to the image blocks.
        'editor' => [],
    ],
];
