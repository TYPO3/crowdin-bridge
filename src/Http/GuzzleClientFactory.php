<?php

declare(strict_types=1);

namespace App\Http;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use Psr\Http\Message\RequestInterface;

final readonly class GuzzleClientFactory
{
    public function __invoke(): ClientInterface
    {
        $stack = HandlerStack::create();
        $stack->push(
            Middleware::mapRequest(
                static fn(RequestInterface $request): RequestInterface
                    => $request->withHeader('User-Agent', 'TYPO3-Crowdin-Bridge (+https://github.com/TYPO3/crowdin-bridge)')
            )
        );

        return new Client(['handler' => $stack]);
    }
}
