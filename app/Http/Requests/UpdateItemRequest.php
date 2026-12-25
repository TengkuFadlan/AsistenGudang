<?php

namespace App\Http\Requests;

use App\Enums\ItemCondition;
use App\Models\Item;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateItemRequest extends FormRequest
{
    public function authorize(): Response
    {
        /** @var Item $item */
        $item = $this->route('item');

        return Gate::forUser($this->user())->inspect('update', $item);
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge([
                'code' => $this->string('code')->trim()->toString(),
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Item $item */
        $item = $this->route('item');

        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:100',
                Rule::unique('items', 'code')
                    ->where('warehouse_id', $item->warehouse_id)
                    ->ignore($item->id),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'condition' => ['required', Rule::enum(ItemCondition::class)],
            'entered_at' => ['required', 'date'],
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_image_ids' => ['nullable', 'array'],
            'remove_image_ids.*' => [
                'integer',
                Rule::exists('item_images', 'id')->where('item_id', $item->id),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama barang wajib diisi.',
            'name.max' => 'Nama barang maksimal 255 karakter.',
            'code.required' => 'Kode barang wajib diisi.',
            'code.max' => 'Kode barang maksimal 100 karakter.',
            'code.unique' => 'Kode barang sudah digunakan di gudang ini.',
            'description.max' => 'Deskripsi maksimal 2000 karakter.',
            'condition.required' => 'Kondisi barang wajib dipilih.',
            'condition.'.Enum::class => 'Kondisi barang tidak valid.',
            'entered_at.required' => 'Tanggal masuk gudang wajib diisi.',
            'entered_at.date' => 'Tanggal masuk gudang tidak valid.',
            'images.array' => 'Format foto barang tidak valid.',
            'images.max' => 'Maksimal 10 foto dalam sekali unggah.',
            'images.*.image' => 'File yang diunggah harus berupa gambar.',
            'images.*.mimes' => 'Gambar harus berformat JPG, JPEG, PNG, atau WEBP.',
            'images.*.max' => 'Ukuran setiap gambar maksimal 4MB.',
            'remove_image_ids.*.exists' => 'Foto yang dipilih tidak ditemukan pada barang ini.',
        ];
    }
}
