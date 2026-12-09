<?php

namespace App\Http\Requests\Admin\Downloads;

use App\Enums\DownloadType;
use App\Models\Download;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Arquivo da área de downloads (PDF, Office ou ZIP, até 20 MB).
 */
class DownloadRequest extends FormRequest
{
    public const MAX_KB = 20480;

    public function authorize(): bool
    {
        $download = $this->route('download');

        return $download
            ? $this->user()->can('update', $download)
            : $this->user()->can('create', Download::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'type' => ['required', Rule::enum(DownloadType::class)],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx,zip', 'max:'.self::MAX_KB],
            'remove_file' => ['boolean'],
            'position' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'active' => ['boolean'],
            'product_ids' => ['array'],
            'product_ids.*' => ['integer', Rule::exists('products', 'id')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'título',
            'type' => 'tipo',
            'file' => 'arquivo',
            'product_ids' => 'produtos',
        ];
    }
}
