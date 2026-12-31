<?php

declare(strict_types=1);

namespace Phil\SpamProtectionBundle\Tests\Functional;

use Override;
use Phil\SpamProtectionBundle\PhilSpamProtectionBundle;
use Phil\SpamProtectionBundle\Tests\Functional\App\TestKernel;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\EventDispatcher\EventDispatcher;

/**
 * The controllers of `assets/package.json` served by AssetMapper, under the name Symfony UX looks for them.
 */
#[CoversClass(PhilSpamProtectionBundle::class)]
final class StimulusControllerTest extends KernelTestCase
{
    #[Override]
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    public function testTheControllerAndItsModuleAreServed(): void
    {
        if (!ContainerBuilder::willBeAvailable('symfony/event-dispatcher', EventDispatcher::class, ['symfony/dependency-injection'])) {
            self::markTestSkipped('The event dispatcher is installed for development only: no kernel can boot.');
        }

        self::bootKernel(['environment' => TestKernel::ASSETS]);
        $mapper = self::getContainer()->get('asset_mapper');
        self::assertInstanceOf(AssetMapperInterface::class, $mapper);

        self::assertNotNull($mapper->getAsset('@phil/spam-protection-bundle/proof_of_work_controller.js'));
        self::assertNotNull($mapper->getAsset('@phil/spam-protection-bundle/proof_of_work.js'));
    }
}
