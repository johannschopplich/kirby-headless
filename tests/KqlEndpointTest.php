<?php

declare(strict_types = 1);

use Kirby\Cms\App;
use Kirby\Cms\User;
use Kirby\Data\Json;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class KqlEndpointTest extends TestCase
{
    protected function tearDown(): void
    {
        $_GET = [];
        unset($_SERVER['HTTP_AUTHORIZATION']);
        App::destroy();
    }

    #[Test]
    public function hides_the_users_a_role_may_not_list(): void
    {
        $_GET = ['query' => 'kirby.users.pluck("email")'];
        $_SERVER['HTTP_AUTHORIZATION'] = 'Basic ' . base64_encode('editor@example.com:secret12');

        $kirby = new App([
            'roots' => [
                'index' => __DIR__,
                'plugins' => dirname(__DIR__) . '/vendor/kirby-plugins'
            ],
            'options' => [
                'api' => ['basicAuth' => true, 'allowInsecure' => true]
            ],
            'blueprints' => [
                'users/editor' => [
                    'name' => 'editor',
                    'permissions' => ['users' => ['list' => false]]
                ]
            ],
            'users' => [
                ['email' => 'admin@example.com', 'role' => 'admin'],
                ['email' => 'editor@example.com', 'role' => 'editor', 'password' => User::hashPassword('secret12')]
            ]
        ]);

        $body = $kirby->router()->call('api/kql', 'GET')->body();

        $this->assertSame(['editor@example.com'], Json::decode($body)['result']);
    }
}
