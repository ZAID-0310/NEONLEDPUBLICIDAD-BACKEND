<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBlogHeadRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'titulo'            => 'required|string',
            'texto_frase'       => 'required|string|max:70',
            'texto_descripcion' => 'required|string|max:120',
            'public_image'      => 'nullable|string',
            'url_image'         => 'nullable|string',
            'alt'               => 'nullable|string|min:60|max:120',
            'title'             => 'nullable|string|min:50|max:70',
            'meta_title'        => 'nullable|string|max:50',
            'meta_descripcion'  => 'nullable|string|max:150',
        ];
    }
}
