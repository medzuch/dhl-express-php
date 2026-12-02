<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\LandedCost;

use InvalidArgumentException;

/**
 * An additional quantity measure for a landed-cost line item
 * (`items[].additionalQuantityDefinitions[]`), e.g. `typeCode: DPR`,
 * `amount: 2`. The 3.4.0 schema requires `typeCode` to be 2–20 characters.
 */
final readonly class AdditionalQuantityDefinition
{
    private const MIN_TYPE_CODE_LENGTH = 2;

    private const MAX_TYPE_CODE_LENGTH = 20;

    public function __construct(
        public string $typeCode,
        public float $amount,
    ) {
        $length = strlen($typeCode);
        if ($length < self::MIN_TYPE_CODE_LENGTH || $length > self::MAX_TYPE_CODE_LENGTH) {
            throw new InvalidArgumentException(sprintf(
                'AdditionalQuantityDefinition typeCode must be %d–%d characters; got %d.',
                self::MIN_TYPE_CODE_LENGTH,
                self::MAX_TYPE_CODE_LENGTH,
                $length,
            ));
        }
    }

    /**
     * @return array{typeCode: string, amount: float}
     */
    public function toArray(): array
    {
        return [
            'typeCode' => $this->typeCode,
            'amount' => $this->amount,
        ];
    }
}
