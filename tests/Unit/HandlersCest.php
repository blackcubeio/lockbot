<?php

declare(strict_types=1);

/**
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Lockbot\Tests\Unit;

use Blackcube\Lockbot\Captcha;
use Blackcube\Lockbot\Handlers\LockbotChallengeHandler;
use Blackcube\Lockbot\Handlers\LockbotSolutionHandler;
use Blackcube\Lockbot\Tests\Support\ReferenceSolutions;
use Blackcube\Lockbot\Tests\Support\UnitTester;
use HttpSoft\Message\ResponseFactory;
use HttpSoft\Message\ServerRequestFactory;
use Psr\Http\Message\ResponseInterface;
use Yiisoft\DataResponse\Formatter\JsonFormatter;
use Yiisoft\DataResponse\ResponseFactory\JsonResponseFactory;

/**
 * Tests for the two handlers, called with PSR-7 requests
 *
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class HandlersCest
{
    private ServerRequestFactory $serverRequestFactory;
    private JsonResponseFactory $jsonResponseFactory;

    public function _before(UnitTester $I): void
    {
        $this->serverRequestFactory = new ServerRequestFactory();
        $this->jsonResponseFactory = new JsonResponseFactory(new ResponseFactory(), new JsonFormatter());
    }

    public function testChallengeIsServedAsJson(UnitTester $I): void
    {
        $challengeHandler = new LockbotChallengeHandler($this->jsonResponseFactory, new Captcha(0, 50));

        $response = $challengeHandler->handle($this->serverRequestFactory->createServerRequest('GET', '/lockbot/challenge'));
        $challenge = $this->decodeBody($response);

        $I->assertSame(200, $response->getStatusCode());
        $I->assertStringContainsString('application/json', $response->getHeaderLine('Content-Type'));
        $I->assertSame([
            'algorithm',
            'salt',
            'hash',
        ], array_keys($challenge));
        $I->assertSame('sha256', $challenge['algorithm']);
        $I->assertSame(64, strlen($challenge['salt']));
        $I->assertSame(64, strlen($challenge['hash']));
    }

    public function testReferenceSolutionsAreVerified(UnitTester $I): void
    {
        foreach (ReferenceSolutions::ALL as $referenceSolution) {
            $I->assertSame([
                'captcha' => true,
            ], $this->postSolution($referenceSolution), $referenceSolution['algorithm']);
        }
    }

    public function testSolutionPostedAsAFormIsVerified(UnitTester $I): void
    {
        $formSolution = array_merge(ReferenceSolutions::SHA256, [
            'solution' => '19',
        ]);

        $I->assertSame([
            'captcha' => true,
        ], $this->postSolution($formSolution));
    }

    public function testSolutionWithoutAlgorithmIsVerifiedWithSha256(UnitTester $I): void
    {
        $sha256Solution = ReferenceSolutions::SHA256;
        unset($sha256Solution['algorithm']);
        $sha512Solution = ReferenceSolutions::SHA512;
        unset($sha512Solution['algorithm']);

        $I->assertSame([
            'captcha' => true,
        ], $this->postSolution($sha256Solution));
        $I->assertSame([
            'captcha' => false,
        ], $this->postSolution($sha512Solution));
    }

    public function testWrongNumberIsRefused(UnitTester $I): void
    {
        $wrongSolution = array_merge(ReferenceSolutions::SHA256, [
            'solution' => 20,
        ]);

        $I->assertSame([
            'captcha' => false,
        ], $this->postSolution($wrongSolution));
    }

    public function testBodyThatIsNotASolutionIsRefused(UnitTester $I): void
    {
        $withoutSalt = ReferenceSolutions::SHA256;
        unset($withoutSalt['salt']);
        $withoutHash = ReferenceSolutions::SHA256;
        unset($withoutHash['hash']);
        $withoutSolution = ReferenceSolutions::SHA256;
        unset($withoutSolution['solution']);
        $negativeSolution = array_merge(ReferenceSolutions::SHA256, [
            'solution' => '-19',
        ]);
        $decimalSolution = array_merge(ReferenceSolutions::SHA256, [
            'solution' => '19.0',
        ]);
        $unknownAlgorithm = array_merge(ReferenceSolutions::SHA256, [
            'algorithm' => 'SHA-256',
        ]);
        $refusedBodies = [
            'no body' => null,
            'empty body' => [],
            'without salt' => $withoutSalt,
            'without hash' => $withoutHash,
            'without solution' => $withoutSolution,
            'negative solution' => $negativeSolution,
            'decimal solution' => $decimalSolution,
            'unknown algorithm' => $unknownAlgorithm,
        ];

        foreach ($refusedBodies as $caseName => $refusedBody) {
            $I->assertSame([
                'captcha' => false,
            ], $this->postSolution($refusedBody), $caseName);
        }
    }

    private function postSolution(?array $parsedBody): array
    {
        $solutionHandler = new LockbotSolutionHandler($this->jsonResponseFactory, new Captcha(0, 50));
        $request = $this->serverRequestFactory
            ->createServerRequest('POST', '/lockbot/solution')
            ->withParsedBody($parsedBody);

        return $this->decodeBody($solutionHandler->handle($request));
    }

    private function decodeBody(ResponseInterface $response): array
    {
        return json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }
}
