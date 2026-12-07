<?php

namespace Infrastructure\Repository;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Garak\OrmCriteria\Filterer;
use Knp\Component\Pager\PaginatorInterface;

abstract class AbstractRepository
{
    protected static string $entity = '';
    protected static string $alias = '';

    public function __construct(
        protected readonly EntityManagerInterface $manager,
        protected readonly PaginatorInterface $paginator,
        protected readonly Filterer $filterer,
    ) {
    }

    protected function getBuilder(): QueryBuilder
    {
        $alias = self::getAlias();

        return $this->manager
            ->createQueryBuilder()
            ->from(static::$entity, $alias) // @phpstan-ignore-line
            ->select($alias)
        ;
    }

    private static function getAlias(): string
    {
        if ('' !== static::$alias) {
            return static::$alias;
        }
        /** @var string $slash */
        $slash = \strrchr(static::$entity, '\\');
        $class = \substr($slash, 1);

        return \strtolower($class[0]);
    }
}
