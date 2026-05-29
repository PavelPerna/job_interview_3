<?php

declare(strict_types=1);

namespace App\Tests;

use App\Router;
use PHPUnit\Framework\TestCase;

class RouterTest extends TestCase
{
    public function test_get_route_is_dispatched(): void
    {
        $router = new Router();
        $called = false;
        $router->get('/ping', function () use (&$called): void {
            $called = true;
        });

        $router->dispatch('GET', '/ping');

        $this->assertTrue($called);
    }

    public function test_post_route_is_dispatched(): void
    {
        $router = new Router();
        $called = false;
        $router->post('/submit', function () use (&$called): void {
            $called = true;
        });

        $router->dispatch('POST', '/submit');

        $this->assertTrue($called);
    }

    public function test_named_param_is_passed_to_handler(): void
    {
        $router   = new Router();
        $captured = null;
        $router->get('/items/{id}', function (array $params) use (&$captured): void {
            $captured = $params;
        });

        $router->dispatch('GET', '/items/42');

        $this->assertSame(['id' => '42'], $captured);
    }

    public function test_multiple_named_params_are_extracted(): void
    {
        $router   = new Router();
        $captured = null;
        $router->get('/users/{userId}/posts/{postId}', function (array $params) use (&$captured): void {
            $captured = $params;
        });

        $router->dispatch('GET', '/users/7/posts/99');

        $this->assertSame(['userId' => '7', 'postId' => '99'], $captured);
    }

    public function test_wrong_method_does_not_dispatch_handler(): void
    {
        $router = new Router();
        $called = false;
        $router->get('/ping', function () use (&$called): void {
            $called = true;
        });

        ob_start();
        $router->dispatch('POST', '/ping');
        ob_end_clean();

        $this->assertFalse($called);
    }

    public function test_unmatched_route_outputs_404_json(): void
    {
        $router = new Router();

        ob_start();
        $router->dispatch('GET', '/does-not-exist');
        $output = ob_get_clean();

        $decoded = json_decode((string) $output, true);
        $this->assertIsArray($decoded);
        $this->assertArrayHasKey('error', $decoded);
        $this->assertSame('Not found', $decoded['error']);
    }

    public function test_get_and_post_on_same_path_dispatch_independently(): void
    {
        $router  = new Router();
        $getHit  = false;
        $postHit = false;

        $router->get('/resource', function () use (&$getHit): void { $getHit = true; });
        $router->post('/resource', function () use (&$postHit): void { $postHit = true; });

        $router->dispatch('GET', '/resource');
        $this->assertTrue($getHit);
        $this->assertFalse($postHit);

        $router->dispatch('POST', '/resource');
        $this->assertTrue($postHit);
    }

    public function test_first_matching_route_wins(): void
    {
        $router = new Router();
        $hits   = [];

        $router->get('/same', function () use (&$hits): void { $hits[] = 'first'; });
        $router->get('/same', function () use (&$hits): void { $hits[] = 'second'; });

        $router->dispatch('GET', '/same');

        $this->assertSame(['first'], $hits);
    }
}
