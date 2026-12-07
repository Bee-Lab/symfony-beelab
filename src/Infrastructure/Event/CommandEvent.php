<?php

namespace Infrastructure\Event;

use Symfony\Component\Messenger\Envelope;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Dispatched after a command has been handled.
 */
final class CommandEvent extends Event
{
    public function __construct(private readonly Envelope $envelope)
    {
    }

    public function getEnvelope(): Envelope
    {
        return $this->envelope;
    }
}
