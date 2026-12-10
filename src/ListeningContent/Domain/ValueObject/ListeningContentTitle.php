<?php

declare(strict_types=1);

namespace Src\ListeningContent\Domain\ValueObject;

use Src\ListeningContent\Domain\Exception\ListeningContentTitleTooLongException;
use Src\Shared\Domain\ValueObject\Base\StringValueObject;

final readonly class ListeningContentTitle extends StringValueObject
{
    public const int MAX_LENGTH = 50;

    protected function validate(string $value): void
    {
        parent::validate($value);

        if (mb_strlen($value) > self::MAX_LENGTH) {
            throw new ListeningContentTitleTooLongException(self::MAX_LENGTH);
        }
    }
}
