<?php

declare(strict_types=1);

namespace App\Http\Requests\Materials;

use App\Models\Material;
use Illuminate\Foundation\Http\FormRequest;

final class DeleteMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $material = $this->route('material');

        return $user !== null && $material instanceof Material && $user->can('delete', $material);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [];
    }
}
