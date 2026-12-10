<?php

declare(strict_types=1);

namespace Src\ListeningContent\Domain\ValueObject;

use Src\Shared\Domain\ValueObject\Base\StringValueObject;

final readonly class ListeningContentTitle extends StringValueObject
{
    public const int MAX_LENGTH = 50;

    protected function validate(string $value): void
    {
        parent::validate($value);

        if (mb_strlen($value) > self::MAX_LENGTH) {
            throw new \InvalidArgumentException('コンテンツのタイトルは'.self::MAX_LENGTH.'文字以内で入力してください。');
        }
    }
}
