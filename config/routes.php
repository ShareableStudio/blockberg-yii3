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

use Blockberg\Yii3\Action\MediaUploadAction;
use Yiisoft\Router\Group;
use Yiisoft\Router\Route;

/** @var array $params */

$route = $params['blockberg/yii3']['route'];

// A map, so an app can replace or switch off (null) a default middleware by its key.
$middlewares = $route['middlewares'];
// Any integer key means a list item (an app's list merged into the default map).
if (!is_array($middlewares) || array_filter(array_keys($middlewares), 'is_int') !== []) {
    throw new InvalidArgumentException(
        'Params blockberg/yii3.route.middlewares must be a map of name => middleware, e.g. [\'auth\' => Authentication::class].',
    );
}

return [
    Group::create($route['prefix'])
        ->middleware(...array_values(array_filter($middlewares, static fn (mixed $m): bool => $m !== null)))
        ->routes(
            Route::post('/media')
                ->action(MediaUploadAction::class)
                ->name('blockberg/media'),
        ),
];
