<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\Product;

/**
 * Response from `GET /products`.
 *
 * Carries the list of DHL products available for the queried
 * origin / destination / weight combination, plus any root-level
 * `warnings` DHL attaches (e.g. "Limited products capabilities").
 */
final readonly class ProductsResponse
{
    /**
     * @param list<Product> $products
     * @param list<string>  $warnings
     */
    public function __construct(
        public array $products,
        public array $warnings = [],
    ) {
    }
}
