<?php

declare(strict_types=1);

/**
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Lockbot;

use InvalidArgumentException;

/**
 * Proof of work captcha.
 *
 * The challenge is {algorithm, salt, hash} with hash = HMAC(algorithm, message: secret number, key: salt). The client
 * finds the number by trying every candidate of the range; verifySolution() recomputes the hash with its answer.
 *
 * The three protected methods are the extension points: secureSalt() when the challenge is generated, then
 * antiReplay() and preCheckValidity() before a solution is verified. Here they do nothing.
 *
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class Captcha
{
    protected Algorithm $algorithm;

    /**
     * @param int $minSecretNumber Lowest secret number of a challenge
     * @param int $maxSecretNumber Highest secret number of a challenge: the work asked to the client
     * @param Algorithm|string $algorithm Hash algorithm, as an Algorithm or as its value ('sha256')
     * @throws InvalidArgumentException When the algorithm is not one of Algorithm
     */
    public function __construct(
        protected int $minSecretNumber = 0,
        protected int $maxSecretNumber = 1000000,
        Algorithm|string $algorithm = Algorithm::SHA256,
    ) {
        $this->setAlgorithm($algorithm);
    }

    /**
     * @param Algorithm|string $algorithm Hash algorithm, as an Algorithm or as its value ('sha256')
     * @throws InvalidArgumentException When the algorithm is not one of Algorithm
     */
    public function setAlgorithm(Algorithm|string $algorithm): void
    {
        if (is_string($algorithm) === true) {
            $namedAlgorithm = Algorithm::tryFrom(strtolower($algorithm));
            if ($namedAlgorithm === null) {
                throw new InvalidArgumentException('Unsupported algorithm: ' . $algorithm);
            }
            $algorithm = $namedAlgorithm;
        }
        $this->algorithm = $algorithm;
    }

    /**
     * @return array{algorithm: string, salt: string, hash: string}
     */
    public function generateChallenge(): array
    {
        $randomSalt = bin2hex(random_bytes(32));
        $securedSalt = $this->secureSalt($randomSalt);
        $secretNumber = random_int($this->minSecretNumber, $this->maxSecretNumber);

        return [
            'algorithm' => $this->algorithm->value,
            'salt' => $securedSalt,
            'hash' => hash_hmac($this->algorithm->value, (string) $secretNumber, $securedSalt),
        ];
    }

    /**
     * @param string $salt Salt of the challenge
     * @param string $hash Hash of the challenge
     * @param int $solution Number found by the client
     */
    public function verifySolution(string $salt, string $hash, int $solution): bool
    {
        $status = false;
        if ($this->antiReplay($hash) === true && $this->preCheckValidity($salt) === true) {
            $expectedHash = hash_hmac($this->algorithm->value, (string) $solution, $salt);
            $status = hash_equals($expectedHash, $hash);
        }

        return $status;
    }

    /**
     * Reads a solution written on one line, as a form field posts it: <salt>:<hash>:<solution>:<algorithm>.
     *
     * @param string $serializedSolution Line written by the client (stringifySolution() of @blackcube/lockbot)
     * @return array{salt: string, hash: string, solution: int, algorithm: string}|null null when the line is not a
     * solution: not four parts, empty salt or hash, number that is not a positive integer, unknown algorithm
     */
    public function unserializeSolution(string $serializedSolution): ?array
    {
        $solution = null;
        $solutionParts = explode(':', $serializedSolution);
        if (count($solutionParts) === 4) {
            $salt = $solutionParts[0];
            $hash = $solutionParts[1];
            $number = $solutionParts[2];
            $algorithm = Algorithm::tryFrom(strtolower($solutionParts[3]));
            if ($salt !== '' && $hash !== '' && ctype_digit($number) === true && $algorithm !== null) {
                $solution = [
                    'salt' => $salt,
                    'hash' => $hash,
                    'solution' => (int) $number,
                    'algorithm' => $algorithm->value,
                ];
            }
        }

        return $solution;
    }

    /**
     * Called first when a solution is verified: false refuses a challenge that has already been answered.
     */
    protected function antiReplay(string $hash): bool
    {
        return true;
    }

    /**
     * Called after antiReplay(): false refuses a salt this server did not issue, or issued too long ago.
     */
    protected function preCheckValidity(string $salt): bool
    {
        return true;
    }

    /**
     * Called when a challenge is generated: turns the random salt into the one sent to the client.
     */
    protected function secureSalt(string $salt): string
    {
        return $salt;
    }
}
