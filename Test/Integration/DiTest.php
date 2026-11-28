<?php
declare(strict_types=1);

namespace LokiCheckout\Au\Test\Integration;

use LokiCheckout\Core\Config\LokiCheckoutModules;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

class DiTest extends TestCase
{
    public function testModuleIsRegisteredAsLokiCheckoutModule(): void
    {
        /** @var LokiCheckoutModules $lokiCheckoutModules */
        $lokiCheckoutModules = Bootstrap::getObjectManager()->get(LokiCheckoutModules::class);
        $this->assertTrue($lokiCheckoutModules->hasModule('LokiCheckout_Au'));
        $this->assertContains('LokiCheckout_Au', $lokiCheckoutModules->getActiveModules());
    }
}
