<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateVehicleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'combustible'      => ['nullable', 'string', 'max:255'],
            'cantidadGomas'    => ['nullable', 'integer', 'min:0'],
            'empresaSatelital' => ['nullable', 'string', 'max:255'],
            'titular'          => ['nullable', 'string', 'max:255'],
            'jurisdiccion'     => ['nullable', 'string', 'max:255'],
            'patentesCuota'    => ['nullable', 'string', 'max:255'],
        ];
    }
}
