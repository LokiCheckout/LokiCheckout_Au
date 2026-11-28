<?php
declare(strict_types=1);

namespace LokiCheckout\Au\Test\Integration\Layout;

use Loki\Components\Util\Controller\LayoutLoader;
use LokiCheckout\Core\Config\Config;
use LokiCheckout\Core\ViewModel\CheckoutState;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\LayoutInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

#[DataFixture(GuestCartFixture::class, as: 'cart')]
#[AppArea('frontend')]
class AustralianAddressFieldsTest extends TestCase
{
    #[ConfigFixture('loki_checkout/general/theme', 'default', 'store', 'default')]
    public function testAustralianFieldsWithDefaultSkin(): void
    {
        $layout = $this->getLayout('AU', 'AU');
        $this->assertAustralianFields($layout, 'shipping');
        $this->assertAustralianFields($layout, 'billing');
    }

    #[ConfigFixture('loki_checkout/general/theme', 'onestep', 'store', 'default')]
    public function testAustralianFieldsWithOnestepSkin(): void
    {
        $layout = $this->getLayout('AU', 'AU');
        $this->assertAustralianFields($layout, 'shipping');
        $this->assertAustralianFields($layout, 'billing');
    }

    #[ConfigFixture('loki_checkout/general/theme', 'default', 'store', 'default')]
    public function testMixedCountriesWithAustralianBillingAddress(): void
    {
        $layout = $this->getLayout('DE', 'AU');
        $this->assertAustralianFields($layout, 'billing');
        $this->assertNotAustralianFields($layout, 'shipping');
        $this->assertGrids($layout, 'billing', 'shipping');
    }

    #[ConfigFixture('loki_checkout/general/theme', 'default', 'store', 'default')]
    public function testMixedCountriesWithAustralianShippingAddress(): void
    {
        $layout = $this->getLayout('AU', 'DE');
        $this->assertAustralianFields($layout, 'shipping');
        $this->assertNotAustralianFields($layout, 'billing');
        $this->assertGrids($layout, 'shipping', 'billing');
    }

    private function assertAustralianFields(LayoutInterface $layout, string $addressType): void
    {
        $expectedLabels = [
            'street0' => 'Address',
            'street1' => 'Apartment, suite, etc (optional)',
            'postcode' => 'Postcode',
            'region' => 'State',
        ];

        foreach ($expectedLabels as $field => $expectedLabel) {
            $block = $this->getBlock($layout, $addressType, $field);
            $this->assertEquals($expectedLabel, (string)$block->getFieldLabel(), $block->getNameInLayout());
        }

        foreach (['street0', 'street1', 'street2'] as $field) {
            $block = $this->getBlock($layout, $addressType, $field);
            $this->assertEquals(12, (int)$block->getMdColSpan(), $block->getNameInLayout().' md_col_span');
        }

        $postcode = $this->getBlock($layout, $addressType, 'postcode');
        $this->assertEquals('2000', $postcode->getPlaceholder());
        $this->assertEquals('9999', $postcode->getFieldAttributes()['x-mask'] ?? null);
    }

    private function assertNotAustralianFields(LayoutInterface $layout, string $addressType): void
    {
        $postcode = $this->getBlock($layout, $addressType, 'postcode');
        $this->assertNotEquals('2000', (string)$postcode->getPlaceholder());
        $this->assertArrayNotHasKey('x-mask', (array)$postcode->getFieldAttributes());

        $street0 = $this->getBlock($layout, $addressType, 'street0');
        $this->assertNotEquals('Address', (string)$street0->getFieldLabel());

        $region = $this->getBlock($layout, $addressType, 'region');
        $this->assertNotEquals('State', (string)$region->getFieldLabel());
    }

    private function assertGrids(LayoutInterface $layout, string $australianType, string $otherType): void
    {
        /** @var Config $config */
        $config = Bootstrap::getObjectManager()->get(Config::class);
        $australianForm = $layout->getBlock('loki-checkout.'.$australianType.'.address.form');
        $otherForm = $layout->getBlock('loki-checkout.'.$otherType.'.address.form');
        $this->assertInstanceOf(AbstractBlock::class, $australianForm);
        $this->assertInstanceOf(AbstractBlock::class, $otherForm);
        $this->assertEquals('australia', $config->getGrid($australianForm)->getName());
        $this->assertNotEquals('australia', $config->getGrid($otherForm)->getName());
    }

    private function getBlock(LayoutInterface $layout, string $addressType, string $field): AbstractBlock
    {
        $blockName = 'loki-checkout.'.$addressType.'.address.'.$field;
        $block = $layout->getBlock($blockName);
        $this->assertInstanceOf(AbstractBlock::class, $block, $blockName);

        return $block;
    }

    private function getLayout(string $shippingCountryId, string $billingCountryId): LayoutInterface
    {
        $objectManager = Bootstrap::getObjectManager();
        /** @var DataFixtureStorageManager $fixtureStorageManager */
        $fixtureStorageManager = $objectManager->get(DataFixtureStorageManager::class);
        /** @var CartInterface $fixtureCart */
        $fixtureCart = $fixtureStorageManager->getStorage()->get('cart');
        /** @var CartRepositoryInterface $cartRepository */
        $cartRepository = $objectManager->get(CartRepositoryInterface::class);
        /** @var Quote $cart */
        $cart = $cartRepository->get((int)$fixtureCart->getId());
        $cart->getShippingAddress()->setCountryId($shippingCountryId);
        $cart->getBillingAddress()->setCountryId($billingCountryId);

        /** @var CheckoutState $checkoutState */
        $checkoutState = $objectManager->get(CheckoutState::class);
        $checkoutState->setQuote($cart);
        $checkoutState->setQuoteId((int)$fixtureCart->getId());
        /** @var CheckoutSession $checkoutSession */
        $checkoutSession = $objectManager->get(CheckoutSession::class);
        $checkoutSession->replaceQuote($cart);

        /** @var LayoutLoader $layoutLoader */
        $layoutLoader = $objectManager->get(LayoutLoader::class);

        return $layoutLoader->load(['checkout_index_index'], [], true);
    }
}
