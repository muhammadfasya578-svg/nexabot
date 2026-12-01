<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTestimonialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'                 => ['required', 'string', 'max:255'],
            'position'             => ['nullable', 'string', 'max:255'],
            'company'              => ['required', 'string', 'max:255'],
            'company_logo'         => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'photo'                => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'rating'               => ['required', 'integer', 'min:1', 'max:5'],
            'testimonial'          => ['required', 'string', 'min:30', 'max:300'],
            'permission_show_logo' => ['nullable', 'boolean'],
            'permission_show_photo'=> ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'        => 'Nama wajib diisi.',
            'company.required'     => 'Nama perusahaan wajib diisi.',
            'rating.required'      => 'Rating wajib dipilih.',
            'rating.min'           => 'Rating minimal 1 bintang.',
            'rating.max'           => 'Rating maksimal 5 bintang.',
            'testimonial.required' => 'Testimoni wajib diisi.',
            'testimonial.min'      => 'Testimoni minimal 30 karakter.',
            'testimonial.max'      => 'Testimoni maksimal 300 karakter.',
            'company_logo.mimes'   => 'Logo perusahaan harus berformat PNG, JPG, JPEG, WEBP, atau SVG.',
            'photo.mimes'          => 'Foto harus berformat PNG, JPG, JPEG, WEBP, atau SVG.',
        ];
    }
}
