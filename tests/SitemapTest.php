<?php

declare(strict_types = 1);

use Kirby\Cms\App;
use Kirby\Data\Json;
use Kirby\Filesystem\Dir;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class SitemapTest extends TestCase
{
    private string $root = __DIR__ . '/fixtures/sitemap';

    protected function tearDown(): void
    {
        unset($_SERVER['HTTP_X_LANGUAGE']);
        App::destroy();
        Dir::remove($this->root);
    }

    #[Test]
    public function leaves_an_untranslated_language_out_of_the_alternates(): void
    {
        $links = $this->sitemap()['/only-english']['links'];

        $this->assertSame(['en', 'x-default'], array_column($links, 'lang'));
    }

    #[Test]
    public function leaves_a_page_out_of_the_sitemap_of_a_language_it_lacks(): void
    {
        $_SERVER['HTTP_X_LANGUAGE'] = 'de';

        $this->assertSame(['/de/about'], array_keys($this->sitemap()));
    }

    #[Test]
    public function points_x_default_at_the_default_language_from_a_non_default_language(): void
    {
        $_SERVER['HTTP_X_LANGUAGE'] = 'de';

        $links = array_column($this->sitemap()['/de/about']['links'], 'url', 'lang');

        $this->assertSame('/about', $links['x-default']);
    }

    #[Test]
    public function maps_de_to_de_ch_with_the_hreflang_option(): void
    {
        $links = $this->sitemap(options: ['headless.sitemap.hreflang' => ['de' => 'de-ch']])['/about']['links'];

        $this->assertSame(['en', 'de-ch', 'x-default'], array_column($links, 'lang'));
    }

    #[Test]
    public function keeps_a_page_without_content_in_every_language(): void
    {
        $links = $this->sitemap([['slug' => 'virtual']])['/virtual']['links'];

        $this->assertSame(['en', 'de', 'x-default'], array_column($links, 'lang'));
    }

    #[Test]
    public function leaves_x_default_out_for_a_page_without_the_default_language(): void
    {
        $_SERVER['HTTP_X_LANGUAGE'] = 'de';

        $links = $this->sitemap([
            [
                'slug' => 'only-german',
                'translations' => [
                    ['code' => 'de', 'content' => ['title' => 'Nur Deutsch']]
                ]
            ]
        ])['/de/only-german']['links'];

        $this->assertSame(['de'], array_column($links, 'lang'));
    }

    #[Test]
    public function lists_the_home_page_under_the_root_path(): void
    {
        $sitemap = $this->sitemap([['slug' => 'home']]);

        $this->assertArrayHasKey('/', $sitemap);
        $this->assertSame(['/', '/de', '/'], array_column($sitemap['/']['links'], 'url'));
    }

    #[Test]
    public function excludes_pages_by_a_pattern_containing_an_exclamation_mark(): void
    {
        $kirby = new App([
            'urls' => [
                'index' => 'https://example.com'
            ],
            'roots' => [
                'index' => $this->root
            ],
            'options' => [
                'headless.sitemap.exclude.pages' => ['blog/(?!keep).*']
            ],
            'site' => [
                'children' => [
                    ['slug' => 'blog', 'children' => [['slug' => 'keep'], ['slug' => 'drop']]]
                ]
            ]
        ]);

        $entries = Json::decode($kirby->router()->call('api/__sitemap__', 'GET')->body())['result'];

        $this->assertSame(['/blog', '/blog/keep'], array_column($entries, 'url'));
    }

    /**
     * @param array<int, array<string, mixed>> $children
     * @param array<string, mixed> $options
     * @return array<string, array<string, mixed>>
     */
    private function sitemap(array $children = [], array $options = []): array
    {
        $kirby = new App([
            'options' => $options,
            // Without an index URL the default language's paths collapse to an empty string.
            'urls' => [
                'index' => 'https://example.com'
            ],
            'roots' => [
                'index' => $this->root
            ],
            'languages' => [
                ['code' => 'en', 'default' => true, 'url' => '/', 'locale' => 'en_US.utf8'],
                ['code' => 'de', 'url' => '/de', 'locale' => 'de_DE.utf8']
            ],
            'site' => [
                'children' => [
                    [
                        'slug' => 'about',
                        'translations' => [
                            ['code' => 'en', 'content' => ['title' => 'About']],
                            ['code' => 'de', 'content' => ['title' => 'Über uns']]
                        ]
                    ],
                    [
                        'slug' => 'only-english',
                        'translations' => [
                            ['code' => 'en', 'content' => ['title' => 'Only English']]
                        ]
                    ],
                    ...$children
                ]
            ]
        ]);

        $entries = Json::decode($kirby->router()->call('api/__sitemap__', 'GET')->body())['result'];

        return array_column($entries, null, 'url');
    }
}
