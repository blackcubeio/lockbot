<?php

declare(strict_types=1);

/**
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Lockbot\Handlers;

use Blackcube\Lockbot\Captcha;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Yiisoft\DataResponse\ResponseFactory\JsonResponseFactory;

/**
 * Handler serving a new challenge: JSON {algorithm, salt, hash}.
 *
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class LockbotChallengeHandler implements RequestHandlerInterface
{
    public function __construct(
        private readonly JsonResponseFactory $jsonResponseFactory,
        private readonly Captcha $captcha,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return $this->jsonResponseFactory->createResponse($this->captcha->generateChallenge());
    }
}
