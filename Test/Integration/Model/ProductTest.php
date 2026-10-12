<?php

declare(strict_types=1);

namespace MageSuite\SeoProductMetatagGeneration\Test\Integration\Model;

/**
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
class ProductTest extends \PHPUnit\Framework\TestCase
{
    protected ?\Magento\Framework\Registry $registry;
    protected ?\Magento\Catalog\Api\ProductRepositoryInterface $productRepository;

    public function setUp(): void
    {
        $objectManager = \Magento\TestFramework\ObjectManager::getInstance();
        $this->registry = $objectManager->get(\Magento\Framework\Registry::class);
        $this->productRepository = $objectManager->create(\Magento\Catalog\Api\ProductRepositoryInterface::class);
    }

    /**
     * @magentoAppArea frontend
     * @magentoDataFixture MageSuite_SeoProductMetatagGeneration::Test/Integration/_files/products.php
     * @magentoConfigFixture current_store seo/product_metatag_generation/is_enabled 1
     * @magentoConfigFixture current_store seo/product_metatag_generation/meta_title Meta Title - {{product_name}} - {{product_brand}}
     * @magentoConfigFixture current_store seo/product_metatag_generation/meta_description Meta Description - {{product_short_description}}
     * @magentoConfigFixture current_store seo/product_metatag_generation/brand description
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('dataProvider')]
    public function testItReturnsCorrectAttributeValue(string $productSku, string $expectedMetaTitle, string $expectedMetaDescription): void
    {
        $product = $this->productRepository->get($productSku);

        if ($this->registry->registry('product')) {
            $this->registry->unregister('product');
        }
        $this->registry->register('product', $product);

        $this->assertEquals($expectedMetaTitle, $product->getMetaTitle());
        $this->assertEquals($expectedMetaDescription, $product->getMetaDescription());
    }

    #[\Magento\TestFramework\Fixture\AppArea('frontend')]
    #[\Magento\TestFramework\Fixture\Config('seo/product_metatag_generation/is_enabled', '0', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\DataFixture('MageSuite_SeoProductMetatagGeneration::Test/Integration/_files/product_with_html_meta_description.php')]
    public function testItStripsHtmlFromStoredDescription(): void
    {
        $product = $this->productRepository->get('product_with_html_meta_description');

        $this->assertSame('Meta description', $product->getMetaDescription());
    }

    public static function dataProvider(): array
    {
        return [
            ['product_without_metatags', 'Meta Title - Product without meta tags - Description', 'Meta Description - Short Description'],
            ['product_with_metatags', 'Meta title text', 'Meta description text']
        ];
    }
}
