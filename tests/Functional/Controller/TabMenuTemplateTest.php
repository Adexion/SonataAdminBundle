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

use Knp\Menu\MenuFactory;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Environment;

final class TabMenuTemplateTest extends KernelTestCase
{
    protected function tearDown(): void
    {
        restore_exception_handler();

        parent::tearDown();
    }

    public function testTopLevelEntriesAreBootstrapNavLinks(): void
    {
        $menu = (new MenuFactory())->createItem('root');
        $menu->addChild('Show', ['uri' => '/show']);
        $menu->addChild('Edit', ['uri' => '/edit'])->setCurrent(true);
        $more = $menu->addChild('More', ['attributes' => ['dropdown' => true]]);
        $more->addChild('All', ['uri' => '/list']);

        $twig = static::getContainer()->get('twig');
        static::assertInstanceOf(Environment::class, $twig);

        $html = $twig->createTemplate(
            '{{ knp_menu_render(menu, {currentClass: "active", template: "@SonataAdmin/Core/tab_menu_template.html.twig"}, "twig") }}'
        )->render(['menu' => $menu]);
        $crawler = new Crawler($html);

        static::assertCount(3, $crawler->filter('ul > li.nav-item > a.nav-link'));
        static::assertSame('/edit', $crawler->filter('a.nav-link.active')->attr('href'));
        static::assertCount(1, $crawler->filter('a.nav-link.dropdown-toggle'));
        static::assertCount(0, $crawler->filter('.dropdown-menu .nav-link'));
        static::assertCount(0, $crawler->filter('.dropdown-menu .nav-item'));
    }
}
