<?php

declare(strict_types = 1);

use Kirby\Cms\App;
use Kirby\Cms\Page;
use Kirby\Content\Field;
use Kirby\Exception\PermissionException;
use Kirby\Kql\Interceptors\Cms\Page as PageInterceptor;
use Kirby\Kql\Interceptors\Content\Field as KqlFieldInterceptor;
use Kirby\Kql\Kql;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class KqlFieldInterceptorTest extends TestCase
{
    protected function tearDown(): void
    {
        App::destroy();
    }

    #[Test]
    public function refuses_resolve_permalinks_on_a_value_from_the_query(): void
    {
        $this->app();

        $this->expectException(PermissionException::class);

        Kql::run('site.foo.or(\'<a href="page://secret-uuid">Secret</a>\').resolvePermalinks');
    }

    /**
     * Kirby reads a flat option key ahead of the nested one.
     */
    #[Test]
    public function refuses_resolve_permalinks_beside_a_flat_kql_interceptors_key(): void
    {
        $this->app(['kql.interceptors' => [Page::class => PageInterceptor::class]]);

        $this->expectException(PermissionException::class);

        Kql::run('site.foo.or(\'<a href="page://secret-uuid">Secret</a>\').resolvePermalinks');
    }

    #[Test]
    public function lets_the_configs_own_field_interceptor_win(): void
    {
        $kirby = $this->app(['kql' => ['interceptors' => [Field::class => KqlFieldInterceptor::class]]]);

        $result = Kql::run('site.foo.or(\'<a href="page://secret-uuid">Secret</a>\').resolvePermalinks');

        $this->assertStringContainsString($kirby->page('secret')->url(), $result);
    }

    private function app(array $options = []): App
    {
        return new App([
            'roots' => [
                'index' => __DIR__,
                'plugins' => dirname(__DIR__) . '/vendor/kirby-plugins'
            ],
            'options' => $options,
            'site' => [
                'drafts' => [
                    ['slug' => 'secret', 'content' => ['uuid' => 'secret-uuid']]
                ]
            ]
        ]);
    }
}
