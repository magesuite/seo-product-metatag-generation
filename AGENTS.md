# MageSuite_SeoProductMetatagGeneration

## Overview

- Module: `MageSuite_SeoProductMetatagGeneration`
- Namespace: `MageSuite\SeoProductMetatagGeneration`
- Package: `creativestyle/magesuite-seo-product-metatag-generation`
- GitLab repo: `magesuite/seo-product-metatag-generation`
- Project: reusable MageSuite module
- Depends on:
  - `MageSuite_DynamicDirectives`: directive pool (`MageSuite\DynamicDirectives\Model\Pool`), base `Directive` class and `DirectiveApplier` that resolve `{{...}}` patterns
  - `MageSuite_SeoLinkMasking`: declared in `composer.json` and `module.xml` sequence, but no class of it is used
- Admin config: MageSuite tab, section `seo`, group `product_metatag_generation`
- ACL: `MageSuite_SeoProductMetatagGeneration::configuration`
- Config reader: `Helper/Configuration.php`

## Summary

Generates product `meta_title` and `meta_description` on the storefront from store-scoped patterns when the product has no own value, using the directives `{{product_name}}`, `{{product_color}}`, `{{product_brand}}` (configurable brand attribute) and `{{product_short_description}}`. It also always outputs the product meta description as plain text (HTML tags stripped, entities decoded, whitespace collapsed), whether the value is stored or generated and whether generation is enabled or not.

## Features

### 1. Meta tag generation from patterns (IPET-1257)

- Why: products without a maintained meta title/description should still get a meaningful one; IPET-1257 added the brand and short description directives because the client's pattern used an undefined `{{brand}}`
- Entry: `Plugin/Catalog/Model/Product/UpdateMetatags.php`, `afterGetData` on `Magento\Catalog\Model\Product`, frontend only (`etc/frontend/di.xml`, sortOrder 10)
- Config: `seo/product_metatag_generation/is_enabled` (default `0`), `meta_title`, `meta_description`, `brand` (no defaults), all store scope
- Logic:
  - only keys listed in the plugin's `keys` argument (`etc/di.xml`: `meta_title`, `meta_description`) are touched; an empty stored value is replaced by `Model/MetatagGenerator.php` -> `Model/MetatagPool.php` -> `Model/Metatag/MetaTitle.php` / `MetaDescription.php`
  - the pattern goes through `MageSuite\DynamicDirectives\Service\DirectiveApplier::apply()`; the four directives are registered in `MageSuite\DynamicDirectives\Model\Pool` (`etc/di.xml`, global)
  - `{{product_brand}}` uses the attribute chosen in `brand` (`Model/Config/Attributes.php` lists all product attributes): option label, else raw value
  - `{{product_color}}` uses the hardcoded attribute code `color`
- Gotchas:
  - directives read the product from the `product` registry key, not the product whose `getData()` was called; generation is correct only on the PDP, and any other product (listings, related products, JSON-LD of children) gets the text of the registered product or empty directive values
  - the plugin runs on every `Product::getData()` call in the frontend area, a hot path; keep the early `in_array` guard first
  - `getData()` without a key (full array) is not affected, only `getData('meta_title')` / `getMetaTitle()` style calls
  - a directive that throws is replaced by an empty string inside `DirectiveApplier`

### 2. Plain-text meta description (IPET-3790)

- Why: the client's audit found escaped HTML (`&lt;p&gt;&nbsp;...`) in `<meta name="description">` because product meta descriptions were maintained with markup
- Entry: same plugin, `Model/Metatag/PlainTextConverter.php`
- Logic:
  - applied to every string `meta_description` result, stored or generated, also when `is_enabled` is `0`
  - block-level tags (`p`, `br`, `li`, `h1`-`h6`, ...) become a space before `strip_tags()`, so words of adjacent blocks do not merge
  - a `<` not followed by a tag start is escaped first, so `a < b` text survives `strip_tags()`
  - entities are decoded (`ENT_QUOTES | ENT_HTML5`), whitespace and non-breaking spaces collapse to one space
- Gotchas:
  - `meta_title` is not converted
  - the value is decoded text; the template that renders the meta tag must escape it

## Known inaccuracies

- `MageSuite_SeoLinkMasking` dependency (composer + sequence) has no usage in the code
- The admin comment for `meta_title` does not list `{{product_short_description}}`, although it works there too
- `composer.json` description ("generates meta tags based on filters") describes the category module, not this one

## Tests

- `Test/Integration/Model/ProductTest.php`: generated vs stored meta title/description with registered product, HTML stripping with generation disabled
- `Test/Unit/Model/Metatag/PlainTextConverterTest.php`: conversion cases
- `vendor/bin/phing tests:integration -Dfolder=vendor/creativestyle/magesuite-seo-product-metatag-generation/Test/` (run as in `mgs-cli`)
- Not covered: `{{product_color}}`, products other than the registered one
