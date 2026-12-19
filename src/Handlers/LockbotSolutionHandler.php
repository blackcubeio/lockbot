<?php

declare(strict_types=1);

/**
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Lockbot\Handlers;

use Blackcube\Lockbot\Algorithm;
use Blackcube\Lockbot\Captcha;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Yiisoft\DataResponse\ResponseFactory\JsonResponseFactory;

/**
 * Handler verifying a solution: the parsed body carries {salt, hash, solution, algorithm?}, the answer is JSON
 * {captcha: bool}.
 *
 * The solution is verified with the algorithm it names, sha256 when it names none. A body that is not a solution
 * (missing field, number that is not a positive integer, unknown algorithm) is answered {captcha: false}.
 *
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class LockbotSolutionHandler implements RequestHandlerInterface
{
    private readonly LoggerInterface $logger;

    public function __construct(
        private readonly JsonResponseFactory $jsonResponseFactory,
        private readonly Captcha $captcha,
        ?LoggerInterface $logger = null,
    ) {
        $this->logger = $logger ?? new NullLogger();
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $isVerified = false;
        $params = $request->getParsedBody();
        if (is_array($params) === true) {
            $salt = $this->getStringParam($params, 'salt');
            $hash = $this->getStringParam($params, 'hash');
            $solution = $this->getSolutionParam($params);
            $algorithm = $this->getStringParam($params, 'algorithm');

            if ($salt !== null && $hash !== null && $solution !== null) {
                try {
                    $this->captcha->setAlgorithm($algorithm ?? Algorithm::SHA256);
                    $isVerified = $this->captcha->verifySolution($salt, $hash, $solution);
                } catch (InvalidArgumentException $e) {
                    $this->logger->warning('Lockbot solution refused', [
                        'algorithm' => $algorithm,
                        'exception' => $e,
                    ]);
                }
            }
        }

        return $this->jsonResponseFactory->createResponse([
            'captcha' => $isVerified,
        ]);
    }

    private function getStringParam(array $params, string $name): ?string
    {
        $param = $params[$name] ?? null;

        return is_string($param) === true && $param !== '' ? $param : null;
    }

    private function getSolutionParam(array $params): ?int
    {
        $solution = null;
        $param = $params['solution'] ?? null;
        if (is_int($param) === true && $param >= 0) {
            $solution = $param;
        } elseif (is_string($param) === true && ctype_digit($param) === true) {
            $solution = (int) $param;
        }

        return $solution;
    }
}
