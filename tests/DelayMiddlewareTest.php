<?php

declare(strict_types=1);

namespace webignition\SymfonyMessengerDelayMiddleware\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Symfony\Component\Messenger\Stamp\DelayStamp;
use webignition\SymfonyMessengerDelayMiddleware\DelayMiddleware;
use webignition\SymfonyMessengerDelayMiddleware\NonDelayedStamp;
use webignition\SymfonyMessengerDelayMiddleware\Tests\Message\BarMessage;
use webignition\SymfonyMessengerDelayMiddleware\Tests\Message\FooMessage;

class DelayMiddlewareTest extends TestCase
{
    /**
     * @param array<class-string, positive-int> $delays
     */
    #[DataProvider('delayIsAppliedDataProvider')]
    public function testDelayIsApplied(array $delays, Envelope $envelopeToDispatch, Envelope $expected): void
    {
        $nextMiddleware = \Mockery::mock(MiddlewareInterface::class);
        $nextMiddleware
            ->shouldReceive('handle')
            ->withArgs(function (Envelope $passedEnvelope) use ($expected) {
                self::assertEquals($expected, $passedEnvelope);

                return true;
            })
            ->andReturn($expected)
        ;

        $middlewareStack = \Mockery::mock(StackInterface::class);
        $middlewareStack
            ->shouldReceive('next')
            ->andReturn($nextMiddleware)
        ;

        $delayMiddleware = new DelayMiddleware($delays);

        $delayMiddleware->handle($envelopeToDispatch, $middlewareStack);
    }

    /**
     * @return array<mixed>
     */
    public static function delayIsAppliedDataProvider(): array
    {
        $fooMessageDelay = 1000;
        $barMessageDelay = 2000;
        $forcedMessageDelay = 3000;

        $delays = [
            FooMessage::class => $fooMessageDelay,
            BarMessage::class => $barMessageDelay,
        ];

        return [
            'no delay configuration' => [
                'delays' => [],
                'envelopeToDispatch' => new Envelope(
                    new FooMessage(),
                ),
                'expected' => new Envelope(
                    new FooMessage(),
                ),
            ],
            'no applicable delay configuration' => [
                'delays' => [
                    FooMessage::class => $fooMessageDelay,
                ],
                'envelopeToDispatch' => new Envelope(
                    new BarMessage(),
                ),
                'expected' => new Envelope(
                    new BarMessage(),
                ),
            ],
            FooMessage::class . ' has applicable delay' => [
                'delays' => $delays,
                'envelopeToDispatch' => new Envelope(
                    new FooMessage(),
                ),
                'expected' => new Envelope(
                    new FooMessage(),
                    [
                        new DelayStamp($fooMessageDelay),
                    ],
                ),
            ],
            BarMessage::class . ' has applicable delay' => [
                'delays' => $delays,
                'envelopeToDispatch' => new Envelope(
                    new BarMessage(),
                ),
                'expected' => new Envelope(
                    new BarMessage(),
                    [
                        new DelayStamp($barMessageDelay),
                    ],
                ),
            ],
            FooMessage::class . ' has applicable delay, is overridden by ' . NonDelayedStamp::class => [
                'delays' => $delays,
                'envelopeToDispatch' => new Envelope(
                    new FooMessage(),
                    [
                        new NonDelayedStamp(),
                    ],
                ),
                'expected' => new Envelope(
                    new FooMessage(),
                    [
                        new NonDelayedStamp(),
                    ],
                ),
            ],
            FooMessage::class . ' has applicable delay, is overridden by existing delay' => [
                'delays' => $delays,
                'envelopeToDispatch' => new Envelope(
                    new FooMessage(),
                    [
                        new DelayStamp($forcedMessageDelay),
                    ],
                ),
                'expected' => new Envelope(
                    new FooMessage(),
                    [
                        new DelayStamp($forcedMessageDelay),
                    ],
                ),
            ],
        ];
    }
}
