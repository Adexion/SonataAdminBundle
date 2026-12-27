<?php

declare(strict_types=1);

/*
 * This file is part of the Sonata Project package.
 *
 * (c) Thomas Rabaix <thomas.rabaix@sonata-project.org>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Sonata\AdminBundle\Tests\Functional\Controller;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;

final class ThemeSwitcherTest extends WebTestCase
{
    protected function tearDown(): void
    {
        restore_exception_handler();

        parent::tearDown();
    }

    public function testThemingIsAbsentUnlessConfigured(): void
    {
        $crawler = $this->requestDashboard('test', 'dark');

        static::assertNull($crawler->filter('html')->attr('data-sonata-theme'));
        static::assertNull($crawler->filter('html')->attr('data-bs-theme'));
        static::assertCount(0, $crawler->filter('[data-sonata-theme-choice]'));
        static::assertSame('dark', $crawler->filter('.app-sidebar')->attr('data-bs-theme'));
    }

    #[DataProvider('provideThemeFromCookieCases')]
    public function testThemeFromCookie(?string $cookie, string $theme, ?string $colorMode, string $sidebarColorMode): void
    {
        $crawler = $this->requestDashboard('themes', $cookie);

        static::assertSame($theme, $crawler->filter('html')->attr('data-sonata-theme'));
        static::assertSame($colorMode, $crawler->filter('html')->attr('data-bs-theme'));
        static::assertSame($sidebarColorMode, $crawler->filter('.app-sidebar')->attr('data-bs-theme'));
        static::assertSame(
            ['default', 'modern', 'dark'],
            $crawler->filter('[data-sonata-theme-choice]')->extract(['data-sonata-theme-choice'])
        );
        static::assertSame($theme, $crawler->filter('[data-sonata-theme-choice].active')->attr('data-sonata-theme-choice'));
    }

    /**
     * @return iterable<string, array{?string, string, ?string, string}>
     */
    public static function provideThemeFromCookieCases(): iterable
    {
        yield 'no cookie falls back to the first theme' => [null, 'default', null, 'dark'];
        yield 'modern has a light sidebar' => ['modern', 'modern', null, 'light'];
        yield 'dark switches Bootstrap color mode' => ['dark', 'dark', 'dark', 'dark'];
        yield 'unknown value is ignored' => ['"><script>', 'default', null, 'dark'];
    }

    private function requestDashboard(string $environment, ?string $cookie): Crawler
    {
        $client = static::createClient(['environment' => $environment]);

        if (null !== $cookie) {
            $client->getCookieJar()->set(new Cookie('sonata_theme', $cookie));
        }

        $crawler = $client->request(Request::METHOD_GET, '/admin/dashboard');

        self::assertResponseIsSuccessful();

        return $crawler;
    }
}
