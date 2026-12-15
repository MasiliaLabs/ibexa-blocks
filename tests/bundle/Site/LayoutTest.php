<?php

declare(strict_types=1);

namespace Masilia\IbexaBlocks\Tests\bundle\Site;

use Ibexa\Contracts\Core\Repository\ContentService;
use Ibexa\Contracts\Core\Repository\LocationService;
use Ibexa\Contracts\Core\Repository\Values\Content\Content;
use Ibexa\Contracts\Core\Repository\Values\Content\Location;
use Ibexa\Contracts\Core\Repository\Values\Content\VersionInfo;
use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;
use Ibexa\Core\Base\Exceptions\NotFoundException;
use Masilia\Bundle\IbexaBlocks\Content\ContentFactory;
use Masilia\Bundle\IbexaBlocks\Controller\LayoutController;
use Masilia\Contracts\IbexaBlocks\CurrentPageMenuProvider;
use Masilia\Contracts\IbexaBlocks\LinkProvider;
use Masilia\Contracts\IbexaBlocks\MenuProvider;
use Masilia\Contracts\IbexaSites\CurrentSite;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteAccessDefinition;
use Masilia\Contracts\IbexaSites\SiteStatus;
use Masilia\IbexaBlocks\Site\LanguageSwitcher;
use Masilia\IbexaBlocks\Site\LayoutProvider;
use Masilia\IbexaBlocks\Site\NullMenuProvider;
use Masilia\IbexaBlocks\Value\Link;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use ReflectionClass;
use Stringable;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

final class LayoutTest extends TestCase
{
    /**
     * @param array<string, mixed> $values Parameter => value, whatever the namespace and scope
     */
    private function config(array $values): ConfigResolverInterface
    {
        $config = $this->createMock(ConfigResolverInterface::class);
        $config->method('hasParameter')->willReturnCallback(static fn (string $name) => array_key_exists($name, $values));
        $config->method('getParameter')->willReturnCallback(static fn (string $name, ?string $namespace = null, ?string $scope = null) => $values[$name.($scope !== null ? '@'.$scope : '')] ?? null);

        return $config;
    }

    public function testTheLayoutContentIsFoundByTheRemoteIdOfTheSiteAndIsNullWhenThereIsNone(): void
    {
        $content = $this->createStub(Content::class);
        $contents = $this->createMock(ContentService::class);
        $contents->expects(self::once())->method('loadContentByRemoteId')->with('site_layout')->willReturn($content);
        $factory = (new ReflectionClass(ContentFactory::class))->newInstanceWithoutConstructor();

        $provider = new LayoutProvider($this->config(['layout_remote_id' => 'site_layout', 'layout_menus' => ['header' => 'main']]), $contents, $factory);

        self::assertSame($content, $provider->content());
        self::assertSame($content, $provider->content(), 'read once');
        self::assertSame('main', $provider->menuType('header'));
        self::assertNull($provider->menuType('footer'));

        $missing = $this->createMock(ContentService::class);
        $missing->method('loadContentByRemoteId')->willThrowException(new NotFoundException('content', 'x'));
        self::assertNull((new LayoutProvider($this->config(['layout_remote_id' => 'x']), $missing, $factory))->content());
        self::assertNull((new LayoutProvider($this->config([]), $contents, $factory))->content(), 'a site with no layout setting has no layout');
    }

    public function testTheLayoutOfTheRegistryOfTheSitesComesBeforeTheSetting(): void
    {
        $front = new SiteAccessDefinition('shop', ['eng-GB'], 'shop.example.org');
        $admin = new SiteAccessDefinition('admin_shop', ['eng-GB'], 'admin.shop.example.org');
        $site = new Site('shop_group', 'Shop', SiteStatus::Active, 2, 'brand', [$front], layoutRemoteId: 'registry_layout', adminSiteaccesses: [$admin]);
        $current = static fn (?string $siteaccess, ?Site $site): CurrentSite => new readonly class($siteaccess, $site) implements CurrentSite {
            public function __construct(private ?string $name, private ?Site $site)
            {
            }

            public function siteaccess(): ?string
            {
                return $this->name;
            }

            public function site(): ?Site
            {
                return $this->site;
            }
        };
        $factory = (new ReflectionClass(ContentFactory::class))->newInstanceWithoutConstructor();
        $load = function (string $expected) {
            $contents = $this->createMock(ContentService::class);
            $contents->expects(self::once())->method('loadContentByRemoteId')->with($expected)->willReturn($this->createStub(Content::class));

            return $contents;
        };
        $config = $this->config(['layout_remote_id' => 'setting_layout']);

        (new LayoutProvider($config, $load('registry_layout'), $factory, $current('shop', $site)))->content();
        (new LayoutProvider($config, $load('setting_layout'), $factory, $current('admin_shop', $site)))->content();
        (new LayoutProvider($config, $load('setting_layout'), $factory, $current('legacy', null)))->content();
        (new LayoutProvider($config, $load('setting_layout'), $factory, $current(null, null)))->content();
        $noLayout = new Site('blog_group', 'Blog', SiteStatus::Active, 3, 'brand', [new SiteAccessDefinition('blog', ['eng-GB'], 'blog.example.org')]);
        (new LayoutProvider($config, $load('setting_layout'), $factory, $current('blog', $noLayout)))->content();
        (new LayoutProvider($config, $load('setting_layout'), $factory))->content();
    }

    public function testTheLanguageSwitcherLinksEachLanguageOfThePageThatASiteaccessOfTheSiteServes(): void
    {
        $config = $this->config([
            'translation_siteaccesses' => ['site', 'site_fr', 'site_ar'],
            'languages@site' => ['eng-GB'],
            'languages@site_fr' => ['fre-FR'],
            'languages@site_ar' => ['ara-SA'],
        ]);
        $links = new class implements LinkProvider {
            public function forLocation(Location $location): Link
            {
                return new Link('/', 'x');
            }

            public function urlForLocation(int $locationId, ?string $siteaccess = null): string
            {
                return sprintf('/%s/%d', $siteaccess ?? 'current', $locationId);
            }
        };
        $version = $this->createMock(VersionInfo::class);
        $version->method('__get')->willReturnCallback(static fn (string $name) => $name === 'languageCodes' ? ['eng-GB', 'fre-FR', 'spa-ES'] : null);
        $content = $this->createMock(Content::class);
        $content->method('getVersionInfo')->willReturn($version);
        $location = $this->createMock(Location::class);
        $location->method('getId')->willReturn(9);
        $location->method('getContent')->willReturn($content);

        $switch = (new LanguageSwitcher($config, $links))->forLocation($location);

        self::assertEquals([new Link('/site/9', 'eng-GB', ['language' => 'eng-GB']), new Link('/site_fr/9', 'fre-FR', ['language' => 'fre-FR'])], $switch, 'the page has no Arabic version, and nobody serves Spanish');
    }

    public function testTheHeaderGetsTheMenuTheLanguagesAndTheLayoutAndTheFooterItsMenus(): void
    {
        $menus = new class implements MenuProvider {
            public function menu(string $type, int $rootLocationId): mixed
            {
                return $type.'@'.$rootLocationId;
            }
        };
        $config = $this->config(['layout_menus' => ['header' => 'main', 'footer' => 'menu_footer', 'footer_bottom' => 'menu_footer_bottom'], 'content.tree_root.location_id' => 62, 'languages' => ['fre-FR']]);
        $layout = new LayoutProvider($config, $this->createStub(ContentService::class), (new ReflectionClass(ContentFactory::class))->newInstanceWithoutConstructor());
        $locations = $this->createMock(LocationService::class);
        $locations->method('loadLocation')->willThrowException(new NotFoundException('location', 1));
        $twig = new Environment(new ArrayLoader([
            '@ibexadesign/layout/header.twig' => 'header {{ menu_header }} {{ switch_languages|length }} {{ current_language }} {{ current_uri }}',
            '@ibexadesign/layout/footer.twig' => 'footer {{ menu_footer }} {{ legal_links }}',
        ]));
        $controller = new LayoutController($layout, $menus, new LanguageSwitcher($config, $this->createStub(LinkProvider::class)), $locations, $config, $twig);

        self::assertSame('header main@62 0 fre-FR /about', $controller->header(5, '/about')->getContent());
        self::assertSame('footer menu_footer@62 menu_footer_bottom@62', $controller->footer()->getContent());
    }

    public function testAProviderThatKnowsTheSiteaccessIsToldThePageOfTheHeaderAndNoPageForTheFooter(): void
    {
        $menus = new class implements CurrentPageMenuProvider {
            public function menu(string $type, int $rootLocationId): mixed
            {
                return 'root-'.$type;
            }

            public function menuFor(string $type, ?Location $current, ?string $currentUri = null): mixed
            {
                return $type.'@'.($current?->getId() ?? 'none').'@'.($currentUri ?? 'no uri');
            }
        };
        $config = $this->config(['layout_menus' => ['header' => 'main', 'footer' => 'menu_footer'], 'content.tree_root.location_id' => 62, 'languages' => ['eng-GB']]);
        $layout = new LayoutProvider($config, $this->createStub(ContentService::class), (new ReflectionClass(ContentFactory::class))->newInstanceWithoutConstructor());
        $version = $this->createStub(VersionInfo::class);
        $version->method('__get')->willReturnCallback(static fn (string $name): mixed => $name === 'languageCodes' ? ['eng-GB'] : null);
        $content = $this->createStub(Content::class);
        $content->method('getVersionInfo')->willReturn($version);
        $page = $this->createStub(Location::class);
        $page->method('getId')->willReturn(77);
        $page->method('getContent')->willReturn($content);
        $locations = $this->createMock(LocationService::class);
        $locations->method('loadLocation')->willReturn($page);
        $twig = new Environment(new ArrayLoader([
            '@ibexadesign/layout/header.twig' => 'header {{ menu_header }}',
            '@ibexadesign/layout/footer.twig' => 'footer {{ menu_footer }} [{{ legal_links }}]',
        ]));
        $controller = new LayoutController($layout, $menus, new LanguageSwitcher($config, $this->createStub(LinkProvider::class)), $locations, $config, $twig);

        self::assertSame('header main@77@/about', $controller->header(77, '/about')->getContent(), 'the page that is shown and its address, not the root of the site');
        self::assertSame('footer menu_footer@none@no uri []', $controller->footer()->getContent(), 'the footer is cached once for the site: no page, and no menu that is not configured');
    }

    public function testAHeaderWhosePageCannotBeLoadedStillGetsItsMenuWithoutAPage(): void
    {
        $menus = new class implements CurrentPageMenuProvider {
            public function menu(string $type, int $rootLocationId): mixed
            {
                return 'root';
            }

            public function menuFor(string $type, ?Location $current, ?string $currentUri = null): mixed
            {
                return ($current === null ? 'no page' : 'a page').' '.$currentUri;
            }
        };
        $config = $this->config(['layout_menus' => ['header' => 'main'], 'content.tree_root.location_id' => 62, 'languages' => ['eng-GB']]);
        $layout = new LayoutProvider($config, $this->createStub(ContentService::class), (new ReflectionClass(ContentFactory::class))->newInstanceWithoutConstructor());
        $locations = $this->createMock(LocationService::class);
        $locations->method('loadLocation')->willThrowException(new NotFoundException('location', 1));
        $twig = new Environment(new ArrayLoader(['@ibexadesign/layout/header.twig' => '{{ menu_header }}']));
        $controller = new LayoutController($layout, $menus, new LanguageSwitcher($config, $this->createStub(LinkProvider::class)), $locations, $config, $twig);

        self::assertSame('no page /gone', $controller->header(5, '/gone')->getContent(), 'the address is known even when the page cannot be loaded');
    }

    public function testWithoutAMenuProviderTheLayoutHasNoMenus(): void
    {
        self::assertNull((new NullMenuProvider())->menu('main', 62));
    }

    public function testWithoutAMenuProviderTheNoticeIsGivenOnceAndNamesThePackage(): void
    {
        $messages = [];
        $logger = $this->createMock(LoggerInterface::class);
        $logger->method('notice')->willReturnCallback(static function (string|Stringable $message, array $context) use (&$messages): void {
            $messages[] = strtr((string) $message, ['{type}' => (string) $context['type']]);
        });
        $provider = new NullMenuProvider($logger);

        self::assertNull($provider->menu('main', 62));
        self::assertNull($provider->menu('menu_footer', 62));

        self::assertCount(1, $messages, 'said once');
        self::assertStringContainsString('"main"', $messages[0]);
        self::assertStringContainsString('masilia/ibexa-menus', $messages[0]);
    }
}
