<?php

declare(strict_types=1);

namespace Medzuch\DhlExpress\Dto\LandedCost;

use InvalidArgumentException;

/**
 * A characteristic of a landed-cost line item that can change its
 * duty or tax treatment (`items[].goodsCharacteristics[]`), e.g.
 * `typeCode: IMPORTER`, `value: Registered`.
 *
 * Both fields are required; the 3.4.0 schema caps `typeCode` at 35
 * and `value` at 50 characters.
 */
final readonly class GoodsCharacteristic
{
    private const MAX_TYPE_CODE_LENGTH = 35;
    private const MAX_VALUE_LENGTH = 50;

    public function __construct(
        public string $typeCode,
        public string $value,
    ) {
        if ($typeCode === '' || strlen($typeCode) > self::MAX_TYPE_CODE_LENGTH) {
            throw new InvalidArgumentException(sprintf(
                'GoodsCharacteristic typeCode must be 1–%d characters; got %d.',
                self::MAX_TYPE_CODE_LENGTH,
                strlen($typeCode),
            ));
        }
        if ($value === '' || strlen($value) > self::MAX_VALUE_LENGTH) {
            throw new InvalidArgumentException(sprintf(
                'GoodsCharacteristic value must be 1–%d characters; got %d.',
                self::MAX_VALUE_LENGTH,
                strlen($value),
            ));
        }
    }

    /**
     * @return array{typeCode: string, value: string}
     */
    public function toArray(): array
    {
        return [
            'typeCode' => $this->typeCode,
            'value' => $this->value,
        ];
    }
}
