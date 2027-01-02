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

use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;

/**
 * Refuses every upload. It is the default `auth` middleware of the upload route: Yii3 has no login of its own, so
 * nobody may upload until the app puts its authentication there (params `blockberg/yii3.route.middlewares.auth`).
 *
 * @internal wired by config/params.php
 */
final class DenyUploads implements MiddlewareInterface
{
    public function __construct(
        private readonly ResponseFactoryInterface $responseFactory,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $this->logger?->warning(
            'Blockberg refused an upload: the app has not set who may upload. Put your authentication middleware in the '
            . 'params, under blockberg/yii3.route.middlewares.auth.',
        );

        $response = $this->responseFactory->createResponse(403)
            ->withHeader('Content-Type', 'application/json; charset=UTF-8');
        $response->getBody()->write('{"error":"Uploads are not set up on this site yet. Ask the site administrator."}');

        return $response;
    }
}
