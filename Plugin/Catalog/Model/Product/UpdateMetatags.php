<?php

declare(strict_types=1);

namespace MageSuite\SeoProductMetatagGeneration\Plugin\Catalog\Model\Product;

class UpdateMetatags
{
    public function __construct(
        protected \MageSuite\SeoProductMetatagGeneration\Helper\Configuration $configuration,
        protected \MageSuite\SeoProductMetatagGeneration\Model\MetatagGenerator $metatagGenerator,
        protected \MageSuite\SeoProductMetatagGeneration\Model\Metatag\PlainTextConverter $plainTextConverter,
        protected array $keys
    ) {}

    public function afterGetData(\Magento\Catalog\Model\Product $subject, $result, $key = '', $index = null)
    {
        if (!in_array($key, $this->keys, true)) {
            return $result;
        }

        if (empty($result) && $this->configuration->isEnabled()) {
            $result = $this->metatagGenerator->generate($key);
        }

        if ($key !== \MageSuite\SeoProductMetatagGeneration\Model\Metatag\MetaDescription::METATAG_KEY || !is_string($result)) {
            return $result;
        }

        return $this->plainTextConverter->convert($result);
    }
}
