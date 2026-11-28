<?php
declare(strict_types=1);

namespace LokiCheckout\Au\Test\Integration\Config\XmlConfig\Value;

use LokiCheckout\Core\Config\XmlConfig;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

class GridLayoutTest extends TestCase
{
    public function testGetGridLayout(): void
    {
        /** @var XmlConfig $xmlConfig */
        $xmlConfig = Bootstrap::getObjectManager()->get(XmlConfig::class);
        $gridLayout = $xmlConfig->getGridLayout('default_grid');

        $grid = $gridLayout->getGridByCountryId('AU');
        $this->assertEquals('australia', $grid->getName());
    }
}
