<?php

namespace Tests\Controller;

use Beelab\TestBundle\Test\WebTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

#[Group('functional')]
final class ProductControllerTest extends WebTestCase
{
    #[Test]
    public function list(): void
    {
        self::$client->request('GET', '/products');
        self::assertResponseIsSuccessful();
        self::submitFormByData('filter', [
            'filter_product[name]' => 'widget',
        ], 'GET');
        self::$client->followRedirect();
        self::assertResponseIsSuccessful();
    }

    #[Test]
    public function createError(): void
    {
        self::$client->request('GET', '/products/create');
        self::submitFormByData('submit');
        self::assertResponseIsUnprocessable();
        self::assertSelectorExists('div.invalid-feedback');
    }

    #[Test]
    public function createOk(): void
    {
        self::$client->request('GET', '/products/create');
        self::submitFormByData('submit', [
            'product[name]' => 'Widget',
            'product[price]' => '1200',
        ]);
        self::$client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('div.alert-success');
    }

    #[Test]
    public function viewNotFound(): void
    {
        self::$client->request('GET', '/products/0193b9e0-0000-7000-8000-000000000000');
        self::assertResponseStatusCodeSame(404);
    }
}
