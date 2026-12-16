<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('put') || $this->isMethod('patch') || $this->filled('_method');
        $mediumId = $this->route('medium');
        $requiredOrSometimes = $isUpdate ? 'sometimes' : 'required';

        $uniqueTitleRule = Rule::unique('media', 'title');
        if ($isUpdate && $mediumId) {
            $uniqueTitleRule = $uniqueTitleRule->ignore($mediumId);
        }

        return [
            'title' => [$requiredOrSometimes, 'string', 'max:255', $uniqueTitleRule],
            'type' => [$requiredOrSometimes, 'string', 'max:100'],
            'creator' => [$requiredOrSometimes, 'string', 'max:255'],
            'year' => [$requiredOrSometimes, 'integer', 'min:1000', 'max:2100'],
            'duration' => [$requiredOrSometimes, 'integer', 'min:1'],
            'file_path' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf,mp3,mp4', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.unique' => 'Judul media sudah ada.',
            'title.required' => 'Judul media wajib diisi.',
            'type.required' => 'Tipe media wajib diisi.',
            'creator.required' => 'Kreator media wajib diisi.',
            'year.required' => 'Tahun rilis wajib diisi.',
            'year.integer' => 'Tahun rilis harus berupa angka.',
            'duration.required' => 'Durasi wajib diisi.',
            'duration.integer' => 'Durasi harus berupa angka.',
            'file_path.file' => 'File upload tidak valid.',
            'file_path.mimes' => 'Format file harus jpg, jpeg, png, webp, pdf, mp3, atau mp4.',
            'file_path.max' => 'Ukuran file maksimal 5MB.',
        ];
    }
}
