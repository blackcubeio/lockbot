<?php

declare(strict_types=1);

/**
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Lockbot\Tests\Unit;

use Blackcube\Lockbot\Algorithm;
use Blackcube\Lockbot\Captcha;
use Blackcube\Lockbot\Tests\Support\ReferenceSolutions;
use Blackcube\Lockbot\Tests\Support\UnitTester;
use InvalidArgumentException;

/**
 * Tests for Captcha against the challenges of blackcube/lockbot 1.1.0
 *
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class CaptchaCest
{
    public function testVerifyAcceptsTheReferenceSolutions(UnitTester $I): void
    {
        foreach (ReferenceSolutions::ALL as $referenceSolution) {
            $captcha = new Captcha(0, 50, $referenceSolution['algorithm']);

            $I->assertTrue($captcha->verifySolution(
                $referenceSolution['salt'],
                $referenceSolution['hash'],
                $referenceSolution['solution'],
            ), $referenceSolution['algorithm']);
        }
    }

    public function testVerifyRefusesAnotherNumber(UnitTester $I): void
    {
        foreach (ReferenceSolutions::ALL as $referenceSolution) {
            $captcha = new Captcha(0, 50, $referenceSolution['algorithm']);

            $I->assertFalse($captcha->verifySolution(
                $referenceSolution['salt'],
                $referenceSolution['hash'],
                $referenceSolution['solution'] + 1,
            ), $referenceSolution['algorithm']);
        }
    }

    public function testVerifyRefusesAnotherAlgorithm(UnitTester $I): void
    {
        $referenceSolution = ReferenceSolutions::SHA256;
        $captcha = new Captcha(0, 50, Algorithm::SHA512);

        $I->assertFalse($captcha->verifySolution(
            $referenceSolution['salt'],
            $referenceSolution['hash'],
            $referenceSolution['solution'],
        ));
    }

    public function testGeneratedChallengeIsSolvedInsideTheRange(UnitTester $I): void
    {
        $captcha = new Captcha(10, 40, Algorithm::SHA384);
        $challenge = $captcha->generateChallenge();

        $I->assertSame('sha384', $challenge['algorithm']);
        $I->assertSame(64, strlen($challenge['salt']));
        $I->assertSame(96, strlen($challenge['hash']));

        $foundNumbers = [];
        for ($candidate = 0; $candidate <= 50; $candidate++) {
            if (hash_hmac('sha384', (string) $candidate, $challenge['salt']) === $challenge['hash']) {
                $foundNumbers[] = $candidate;
            }
        }

        $I->assertCount(1, $foundNumbers);
        $I->assertGreaterThanOrEqual(10, $foundNumbers[0]);
        $I->assertLessThanOrEqual(40, $foundNumbers[0]);
        $I->assertTrue($captcha->verifySolution($challenge['salt'], $challenge['hash'], $foundNumbers[0]));
    }

    public function testTwoChallengesDiffer(UnitTester $I): void
    {
        $captcha = new Captcha(0, 50);
        $firstChallenge = $captcha->generateChallenge();
        $secondChallenge = $captcha->generateChallenge();

        $I->assertSame('sha256', $firstChallenge['algorithm']);
        $I->assertNotSame($firstChallenge['salt'], $secondChallenge['salt']);
        $I->assertNotSame($firstChallenge['hash'], $secondChallenge['hash']);
    }

    public function testAlgorithmNameIsReadWithoutCase(UnitTester $I): void
    {
        $referenceSolution = ReferenceSolutions::SHA512;
        $captcha = new Captcha(0, 50, 'SHA512');

        $I->assertTrue($captcha->verifySolution(
            $referenceSolution['salt'],
            $referenceSolution['hash'],
            $referenceSolution['solution'],
        ));
    }

    public function testUnknownAlgorithmIsRefused(UnitTester $I): void
    {
        $I->expectThrowable(
            new InvalidArgumentException('Unsupported algorithm: invalid'),
            static function (): void {
                new Captcha(0, 50, 'invalid');
            },
        );

        $captcha = new Captcha(0, 50);
        $I->expectThrowable(
            new InvalidArgumentException('Unsupported algorithm: SHA-256'),
            static function () use ($captcha): void {
                $captcha->setAlgorithm('SHA-256');
            },
        );
    }

    public function testUnserializeReadsTheLineOfTheClient(UnitTester $I): void
    {
        foreach (ReferenceSolutions::ALL as $referenceSolution) {
            $captcha = new Captcha(0, 50);
            $serializedSolution = $referenceSolution['salt']
                . ':' . $referenceSolution['hash']
                . ':' . $referenceSolution['solution']
                . ':' . strtoupper($referenceSolution['algorithm']);

            $solution = $captcha->unserializeSolution($serializedSolution);

            $I->assertSame([
                'salt' => $referenceSolution['salt'],
                'hash' => $referenceSolution['hash'],
                'solution' => $referenceSolution['solution'],
                'algorithm' => $referenceSolution['algorithm'],
            ], $solution);

            $captcha->setAlgorithm($solution['algorithm']);
            $I->assertTrue($captcha->verifySolution($solution['salt'], $solution['hash'], $solution['solution']));
        }
    }

    public function testUnserializeRefusesWhatIsNotASolution(UnitTester $I): void
    {
        $captcha = new Captcha(0, 50);
        $referenceSolution = ReferenceSolutions::SHA256;
        $salt = $referenceSolution['salt'];
        $hash = $referenceSolution['hash'];
        $refusedLines = [
            'empty line' => '',
            'three parts' => $salt . ':' . $hash . ':19',
            'five parts' => $salt . ':' . $hash . ':19:sha256:more',
            'empty salt' => ':' . $hash . ':19:sha256',
            'empty hash' => $salt . '::19:sha256',
            'number with letters' => $salt . ':' . $hash . ':19x:sha256',
            'negative number' => $salt . ':' . $hash . ':-19:sha256',
            'empty number' => $salt . ':' . $hash . '::sha256',
            'WebCrypto algorithm' => $salt . ':' . $hash . ':19:SHA-256',
        ];

        foreach ($refusedLines as $reason => $refusedLine) {
            $I->assertNull($captcha->unserializeSolution($refusedLine), $reason);
        }
    }

    public function testSecureSaltIsTheSaltOfTheChallenge(UnitTester $I): void
    {
        $captcha = new class (0, 50) extends Captcha {
            protected function secureSalt(string $salt): string
            {
                return 'secured-' . $salt;
            }
        };

        $challenge = $captcha->generateChallenge();

        $I->assertStringStartsWith('secured-', $challenge['salt']);
        $I->assertSame(72, strlen($challenge['salt']));

        $foundNumbers = [];
        for ($candidate = 0; $candidate <= 50; $candidate++) {
            if (hash_hmac('sha256', (string) $candidate, $challenge['salt']) === $challenge['hash']) {
                $foundNumbers[] = $candidate;
            }
        }

        $I->assertCount(1, $foundNumbers);
    }

    public function testAntiReplayRefusesBeforeTheHashIsChecked(UnitTester $I): void
    {
        $referenceSolution = ReferenceSolutions::SHA256;
        $captcha = new class (0, 50) extends Captcha {
            protected function antiReplay(string $hash): bool
            {
                return false;
            }
        };

        $I->assertFalse($captcha->verifySolution(
            $referenceSolution['salt'],
            $referenceSolution['hash'],
            $referenceSolution['solution'],
        ));
    }

    public function testPreCheckValidityRefusesBeforeTheHashIsChecked(UnitTester $I): void
    {
        $referenceSolution = ReferenceSolutions::SHA256;
        $captcha = new class (0, 50) extends Captcha {
            protected function preCheckValidity(string $salt): bool
            {
                return false;
            }
        };

        $I->assertFalse($captcha->verifySolution(
            $referenceSolution['salt'],
            $referenceSolution['hash'],
            $referenceSolution['solution'],
        ));
    }
}
