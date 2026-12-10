<?php

namespace App\Http\Requests\Rol;

use Illuminate\Contracts\Validation\Validator;
use App\Models\Permiso;
use App\Models\Rol;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class SyncPermisosRolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'permisos'   => ['required', 'array'],
            'permisos.*' => ['exists:permisos,id_permiso'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $rolId = $this->route('id');
            if (!$rolId) {
                return;
            }

            
            $rol = Rol::find($rolId);
            if (!$rol) {
                return;
            }

            if (strtolower(trim((string) $rol->nombre)) !== 'ventas') {
                return;
            }

            $permisosEnviados = array_map('intval', (array) $this->input('permisos', []));

            $slugsProhibidos = [
                'ver-modales',
                'editar-modales',
                'eliminar-modales',
            ];

            $idsProhibidos = array_map(
                'intval',
                Permiso::whereIn('slug', $slugsProhibidos)->pluck('id_permiso')->all()
            );

            if (!empty(array_intersect($permisosEnviados, $idsProhibidos))) {
                $validator->errors()->add(
                    'permisos',
                    'El rol ventas no puede tener asignados permisos del módulo de modales.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'permisos.required' => 'Debes enviar al menos un permiso.',
            'permisos.array'    => 'Los permisos deben ser un arreglo.',
            'permisos.*.exists' => 'Uno o más permisos seleccionados no existen.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json(['errors' => $validator->errors()], 422)
        );
    }
}
