<?php

namespace Infrastructure\EventListener;

use Infrastructure\Event\CommandEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RequestStack;

final readonly class CommandFlashListener
{
    public function __construct(private RequestStack $requestStack)
    {
    }

    #[AsEventListener]
    public function __invoke(CommandEvent $event): void
    {
        $request = $this->requestStack->getCurrentRequest();
        if (null === $request || $request->isXmlHttpRequest()) {
            return; // no flashes for ajax requests!
        }
        $command = $event->getEnvelope()->getMessage();
        /** @var \Symfony\Component\HttpFoundation\Session\Session<mixed> $session */
        $session = $request->getSession();
        $bag = $session->getFlashBag();
        if (\property_exists($command, 'info')) {
            $bag->add('info', $command::$info);
        } elseif (\property_exists($command, 'success')) {
            $bag->add('success', $command::$success);
        }
    }
}
