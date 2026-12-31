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

namespace Blockberg\Yii3\Storage;

use Blockberg\Core\Exception\MediaStorageException;
use Blockberg\Core\Media\MediaItem;
use Blockberg\Core\Media\MediaStorageInterface;
use Blockberg\Core\Media\ValidatedMedia;
use Yiisoft\Aliases\Aliases;
use Yiisoft\Files\FileHelper;

/**
 * Stores editor uploads in a local public directory, at `{directory}/{year}/{month}/{content hash}.{extension}`,
 * served at `{url}/{year}/{month}/…`. Both may be aliases (`@public/uploads`, `@baseUrl/uploads`). The same file
 * uploaded twice in a month lands on the same path.
 *
 * @internal wired by config/di.php; apps replace MediaStorageInterface instead
 */
final class YiiMediaStorage implements MediaStorageInterface
{
    public function __construct(
        private readonly Aliases $aliases,
        private readonly string $directory,
        private readonly string $url,
    ) {
    }

    public function store(ValidatedMedia $media): MediaItem
    {
        $hash = @hash_file('sha256', $media->path);
        if ($hash === false) {
            throw new MediaStorageException('The uploaded file could not be read for storage.');
        }

        $path = date('Y') . '/' . date('m') . '/' . substr($hash, 0, 32) . '.' . $media->extension();
        $target = rtrim($this->aliases->get($this->directory), '/\\') . '/' . $path;

        try {
            FileHelper::ensureDirectory(dirname($target));
        } catch (\RuntimeException $e) {
            throw new MediaStorageException('The media directory could not be created.', 0, $e);
        }
        if (!@copy($media->path, $target)) {
            throw new MediaStorageException('The media directory failed to store the file.');
        }

        return new MediaItem(
            id: $path,
            url: rtrim($this->aliases->get($this->url), '/') . '/' . $path,
            mime: $media->mime,
            width: $media->width,
            height: $media->height,
        );
    }
}
