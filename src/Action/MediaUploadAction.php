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

namespace Blockberg\Yii3\Action;

use Blockberg\Core\Exception\MediaStorageException;
use Blockberg\Core\Exception\MediaValidationException;
use Blockberg\Core\Media\MediaStorageInterface;
use Blockberg\Core\Media\MediaValidator;
use Blockberg\Core\Media\UploadedMedia;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UploadedFileInterface;
use Psr\Log\LoggerInterface;

/**
 * The editor's upload endpoint (route `blockberg/media`): takes the file from the `file` field, validates it
 * with core's MediaValidator and stores it. Answers core's MediaItem JSON, or `{"error": "…"}` with 422 / 500.
 * CSRF and access checks are the route's middlewares (params `blockberg/yii3.route.middlewares`).
 *
 * @internal wired by config/routes.php
 */
final class MediaUploadAction
{
    public function __construct(
        private readonly MediaValidator $validator,
        private readonly MediaStorageInterface $storage,
        private readonly ResponseFactoryInterface $responseFactory,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    public function __invoke(ServerRequestInterface $request): ResponseInterface
    {
        $file = $request->getUploadedFiles()['file'] ?? null;

        if ($file instanceof UploadedFileInterface && in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            return $this->json(['error' => sprintf(
                'The file %s is larger than the server accepts. Upload a smaller file.',
                (string) $file->getClientFilename(),
            )], 422);
        }
        // Files over post_max_size arrive with no file at all.
        if (!$file instanceof UploadedFileInterface || $file->getError() !== UPLOAD_ERR_OK) {
            return $this->json(['error' => 'No file was uploaded.'], 422);
        }

        $path = $this->localPath($file);
        $temporary = null;
        if ($path === null) {
            $temporary = $this->copyToTemporaryFile($file);
            if ($temporary === null) {
                return $this->json(['error' => 'The uploaded file could not be read.'], 422);
            }
            $path = $temporary;
        }

        try {
            $item = $this->storage->store($this->validator->validate(new UploadedMedia(
                $path,
                (string) $file->getClientFilename(),
                (string) $file->getClientMediaType(),
                (int) $file->getSize(),
            )));
        } catch (MediaValidationException $e) {
            return $this->json(['error' => $e->getMessage()], 422);
        } catch (MediaStorageException $e) {
            $this->logger?->error('Blockberg could not store an upload: {message}', [
                'message' => $e->getMessage(),
                'exception' => $e,
            ]);

            return $this->json(['error' => 'The file could not be stored. Try again later, or ask the site administrator.'], 500);
        } finally {
            if ($temporary !== null) {
                @unlink($temporary);
            }
        }

        return $this->json($item->toArray(), 200);
    }

    /**
     * Copies an upload that has no file on disk (a PSR-7 stream such as php://temp) to a temporary file, so
     * core's validator can inspect it. The caller deletes the file.
     */
    private function copyToTemporaryFile(UploadedFileInterface $file): ?string
    {
        $path = tempnam(sys_get_temp_dir(), 'blockberg');
        if ($path === false) {
            return null;
        }

        try {
            $stream = $file->getStream();
            if ($stream->isSeekable()) {
                $stream->rewind();
            }
            $target = fopen($path, 'wb');
            if ($target === false) {
                throw new \RuntimeException('The temporary file could not be opened.');
            }
            try {
                while (!$stream->eof()) {
                    fwrite($target, $stream->read(65536));
                }
            } finally {
                fclose($target);
            }
        } catch (\RuntimeException) {
            @unlink($path);

            return null;
        }

        return $path;
    }

    /**
     * The uploaded file as a path on disk: PHP's temporary file when there is one (the usual SAPI upload).
     */
    private function localPath(UploadedFileInterface $file): ?string
    {
        $uri = $file->getStream()->getMetadata('uri');

        return is_string($uri) && is_file($uri) ? $uri : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function json(array $data, int $status): ResponseInterface
    {
        $response = $this->responseFactory->createResponse($status)
            ->withHeader('Content-Type', 'application/json; charset=UTF-8');
        $response->getBody()->write(json_encode($data, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        return $response;
    }
}
