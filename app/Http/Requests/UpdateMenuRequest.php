<?php

namespace App\Http\Requests;

use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => strtoupper(trim((string) $this->input('code', ''))),
            'name' => trim((string) $this->input('name', '')),
        ]);
    }

    public function rules(): array
    {
        $menuId = $this->route('menu') ? $this->route('menu')->id : null;
        $tenantId = TenantContext::id();

        return [
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('menus', 'code')
                    ->where(fn($q) => $tenantId !== null ? $q->where('tenant_id', $tenantId) : $q)
                    ->ignore($menuId),
            ],
            'name' => ['required', 'string', 'max:100'],
            'price' => ['required', 'numeric', 'min:0'],
            'profit_percentage' => ['required_without:use_global_profit', 'nullable', 'numeric', 'min:0', 'max:100'],
            'category_id' => [
                'required',
                Rule::exists('categories', 'id')->where(fn($q) => $tenantId !== null ? $q->where('tenant_id', $tenantId) : $q),
            ],
            'use_global_profit' => ['sometimes', 'boolean'],
            'status' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'profit_percentage.required_without' => 'Margin keuntungan khusus wajib diisi jika tidak menggunakan margin global.',
        ];
    }
}
