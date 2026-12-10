<?php

declare(strict_types=1);

namespace Src\ListeningContent\Domain\Exception;

final class ListeningContentTitleTooLongException extends \InvalidArgumentException
{
    public function __construct(int $maxLength)
    {
        parent::__construct('コンテンツのタイトルは'.$maxLength.'文字以内で入力してください。');
    }
}
