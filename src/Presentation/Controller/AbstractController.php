<?php

namespace Presentation\Controller;

use Application\Bus\QueryBusInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController as SfController;
use Symfony\Component\HttpFoundation\Request;

abstract class AbstractController extends SfController
{
    protected const array DELETE = [Request::METHOD_GET, Request::METHOD_DELETE];
    protected const array GET = [Request::METHOD_GET];
    protected const array POST = [Request::METHOD_GET, Request::METHOD_POST];
    protected const array PUT = [Request::METHOD_GET, Request::METHOD_PUT];

    public function __construct(protected readonly QueryBusInterface $queryBus)
    {
    }
}
