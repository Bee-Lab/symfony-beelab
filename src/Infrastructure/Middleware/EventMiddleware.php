<?php

namespace Infrastructure\Middleware;

use Infrastructure\Event\CommandEvent;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

final readonly class EventMiddleware implements MiddlewareInterface
{
    public function __construct(private EventDispatcherInterface $dispatcher)
    {
    }

    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        $envelope = $stack->next()->handle($envelope, $stack);
        $this->dispatcher->dispatch(new CommandEvent($envelope));

        return $envelope;
    }
}
