<?php

declare(strict_types=1);

namespace Masilia\IbexaBlocks\Tests\bundle\Site;

use Masilia\IbexaBlocks\Tests\Support\TestSettings;
use PHPUnit\Framework\TestCase;

final class SettingsProviderTest extends TestCase
{
    public function testASettingNobodySaysKeepsTheDefaultOfTheValueObject(): void
    {
        $provider = TestSettings::fromParameters([]);

        self::assertSame('title', $provider->forms()->titleField);
        self::assertNull($provider->forms()->fromAddress);
        self::assertSame(60, $provider->forms()->maxFields);
    }

    public function testTheSettingsAreThoseOfTheSiteTheResolverAnswersFor(): void
    {
        $provider = TestSettings::fromParameters([
            'masilia_ibexa_blocks:forms.title_field' => 'heading',
            'masilia_ibexa_blocks:forms.recipients_field' => 'to',
            'masilia_ibexa_blocks:forms.contact.captcha' => false,
        ]);

        self::assertSame('heading', $provider->forms()->titleField);
        self::assertSame('to', $provider->forms()->recipientsField);
        self::assertFalse($provider->contact()->captcha);
    }

    public function testTheConventionsAreSharedByTheNamesOfTheirSettings(): void
    {
        $provider = TestSettings::fromParameters([
            'masilia_ibexa_blocks:conventions.page_type' => 'article',
            'masilia_ibexa_blocks:conventions.blocks_field' => 'sections',
        ]);

        $shared = $provider->sharedConventions();

        self::assertSame('article', $shared['page_type']);
        self::assertSame('sections', $shared['blocks_field']);
        self::assertSame(['page_type', 'blocks_field', 'items_field', 'items_field_by_type', 'block_group', 'content_groups', 'blocks_folder_suffix'], array_keys($shared));
    }

    public function testTheAddressOfTheRegistryComesBeforeTheConfiguredOne(): void
    {
        $provider = TestSettings::fromParameters([
            'masilia_ibexa_sites:site_email' => 'hello@fossil.example',
            'masilia_ibexa_blocks:forms.from_address' => 'contact@imal.example',
        ]);

        self::assertSame('hello@fossil.example', $provider->forms()->fromAddress);
        self::assertSame('hello@fossil.example', $provider->contact()->fromAddress);
    }

    public function testAnEmptyAddressIsNoAddress(): void
    {
        $provider = TestSettings::fromParameters(['masilia_ibexa_sites:site_email' => '', 'masilia_ibexa_blocks:forms.from_address' => '']);

        self::assertNull($provider->forms()->fromAddress);
    }

    public function testWhatTheResolverSaidIsKeptForTheRequestAndForgottenAtTheNextOne(): void
    {
        $calls = 0;
        $site = 'imal';
        $resolver = new class($calls, $site) implements \Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface {
            public function __construct(private int &$calls, private string &$site)
            {
            }

            public function getParameter(string $paramName, ?string $namespace = null, ?string $scope = null): mixed
            {
                ++$this->calls;

                return 'Subject of '.$this->site;
            }

            public function hasParameter(string $paramName, ?string $namespace = null, ?string $scope = null): bool
            {
                return $paramName === 'forms.title_field';
            }

            public function setDefaultNamespace(string $defaultNamespace): void
            {
            }

            public function getDefaultNamespace(): string
            {
                return 'masilia_ibexa_blocks';
            }
        };
        $provider = new \Masilia\Bundle\IbexaBlocks\Site\SettingsProvider($resolver);

        self::assertSame('Subject of imal', $provider->forms()->titleField);
        $provider->forms();
        $provider->forms();
        self::assertSame(1, $calls, 'asked once for the request');

        $site = 'fossil';
        self::assertSame('Subject of imal', $provider->forms()->titleField, 'the siteaccess does not change within a request');
        $provider->reset();
        self::assertSame('Subject of fossil', $provider->forms()->titleField, 'a worker that serves another site starts again');
    }
}
