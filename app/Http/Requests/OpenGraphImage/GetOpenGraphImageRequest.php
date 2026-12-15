<?php

declare(strict_types=1);

namespace App\Http\Requests\OpenGraphImage;

use Illuminate\Foundation\Http\FormRequest;
use Src\OpenGraphImage\Application\UseCase\Query\GetOpenGraphImage\GetOpenGraphImageInput;

final class GetOpenGraphImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['url' => ['required', 'string']];
    }

    public function validationData(): array
    {
        return $this->isJson() ? $this->json()->all() : [];
    }

    public function toInput(): GetOpenGraphImageInput
    {
        return new GetOpenGraphImageInput($this->validated('url'));
    }
}
