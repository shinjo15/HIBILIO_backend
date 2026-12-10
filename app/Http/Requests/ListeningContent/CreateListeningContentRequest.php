<?php

declare(strict_types=1);

namespace App\Http\Requests\ListeningContent;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Src\ListeningContent\Application\UseCase\CreateListeningContent\CreateListeningContentInput;
use Src\ListeningContent\Domain\ValueObject\ListeningContentTitle;
use Src\ListeningContent\Domain\ValueObject\ListeningContentUrl;
use Src\Shared\Domain\ValueObject\Identifier\AccountIdentifier;

final class CreateListeningContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'url' => ['required', 'string', static function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_string($value) || filter_var($value, FILTER_VALIDATE_URL) === false) {
                    $fail('コンテンツのURLは有効な形式である必要があります。');
                }
            }],
            'title' => ['bail', 'nullable', 'string', 'max:'.ListeningContentTitle::MAX_LENGTH],
        ];
    }

    public function messages(): array
    {
        return [
            'title.string' => 'コンテンツのタイトルは文字列で入力してください。',
            'title.max' => 'コンテンツのタイトルは:max文字以内で入力してください。',
        ];
    }

    public function toInput(string $accountIdentifier): CreateListeningContentInput
    {
        $title = $this->validated('title');

        return new CreateListeningContentInput(
            new AccountIdentifier($accountIdentifier),
            new ListeningContentUrl($this->validated('url')),
            $title === null ? null : new ListeningContentTitle($title),
        );
    }
}
