<?php

namespace App\Http\Requests;

use App\Enums\ClothingCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the Add page: one JPG or PNG photo plus the piece's name, colour and category.
 */
class StoreClothingItemRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * `mimes` checks the file's contents, not just its name, so a renamed GIF
     * or PDF is still refused.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:'.config('veste.upload_max_kilobytes')],
            'name' => ['required', 'string', 'max:120'],
            'colour' => ['required', 'string', 'max:40'],
            'category' => ['required', Rule::enum(ClothingCategory::class)],
        ];
    }

    /**
     * Plain-language error messages shown under each field.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $megabytes = (int) (config('veste.upload_max_kilobytes') / 1024);

        return [
            'image.required' => 'Choose a photo of the piece to upload.',
            'image.file' => 'Choose a photo of the piece to upload.',
            'image.uploaded' => "The photo didn't upload. Try again with a JPG or PNG of {$megabytes} MB or less.",
            'image.mimes' => 'This file type is not supported. Upload a JPG or PNG image.',
            'image.max' => "This photo is larger than {$megabytes} MB. Choose a smaller one.",
            'name.required' => 'Give the piece a name.',
            'colour.required' => 'Enter the main colour.',
            'category.required' => 'Choose a category.',
            'category.enum' => 'Choose a category from the list.',
        ];
    }
}
