<?php

namespace App\Http\Requests;

use App\Models\Digitalizacion;
use Illuminate\Foundation\Http\FormRequest;

class OcrCierreDocumentalRequest extends FormRequest
{
    /*
    |--------------------------------------------------------------------------
    | Tipos documentales admitidos
    |--------------------------------------------------------------------------
    */

    private const TIPOS_ACTA = [
        'acta_historica',
        'acta_subsanacion',
    ];

    /*
    |--------------------------------------------------------------------------
    | Autorización del usuario
    |--------------------------------------------------------------------------
    */

    public function authorize(): bool
    {
        $usuario = $this->user();

        $digitalizacion = $this->route(
            'digitalizacion'
        );

        if (
            !$usuario
            || !$usuario->activo
            || !$digitalizacion instanceof Digitalizacion
        ) {
            return false;
        }

        $permisos = [
            'digitalizaciones.ver',
            'digitalizaciones.revisar',
            'estudiantes.ver',
        ];

        if (
            in_array(
                $digitalizacion->tipo_documento,
                self::TIPOS_ACTA,
                true
            )
        ) {

            $permisos[] = 'actas.ver';

        } elseif (
            $digitalizacion->tipo_documento
            === 'certificado_historico'
        ) {

            $permisos[] = 'certificados.ver';

        } else {

            return false;

        }

        foreach ($permisos as $permiso) {

            if (!$usuario->hasPermission($permiso)) {

                return false;

            }

        }

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | Preparación de la solicitud
    |--------------------------------------------------------------------------
    */

    protected function prepareForValidation(): void
    {
        if (
            strlen($this->getContent())
            > 65536
        ) {

            abort(
                413,
                'La solicitud de cierre supera el tamaño permitido.'
            );

        }

        $observacion = $this->input(
            'observacion'
        );

        if (is_string($observacion)) {

            $observacion = trim(
                $observacion
            );

            $this->merge([
                'observacion' =>
                    $observacion === ''
                        ? null
                        : $observacion,
            ]);

        }
    }

    /*
    |--------------------------------------------------------------------------
    | Reglas de validación
    |--------------------------------------------------------------------------
    */

    public function rules(): array
    {
        return [

            'revision_version' => [
                'required',
                'string',
                'max:100',
            ],

            'confirmar_cierre' => [
                'required',
                'accepted',
            ],

            'observacion' => [
                'nullable',
                'string',
                'max:10000',
            ],

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Mensajes personalizados
    |--------------------------------------------------------------------------
    */

    public function messages(): array
    {
        return [

            'revision_version.required' =>
                'La versión de revisión es obligatoria.',

            'revision_version.string' =>
                'La versión de revisión no es válida.',

            'revision_version.max' =>
                'La versión de revisión supera el tamaño permitido.',

            'confirmar_cierre.required' =>
                'Debe confirmar expresamente el cierre documental.',

            'confirmar_cierre.accepted' =>
                'Debe autorizar el cierre documental definitivo.',

            'observacion.string' =>
                'La observación debe ser un texto válido.',

            'observacion.max' =>
                'La observación no puede superar los 10000 caracteres.',

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Nombres de atributos
    |--------------------------------------------------------------------------
    */

    public function attributes(): array
    {
        return [

            'revision_version' =>
                'versión de revisión',

            'confirmar_cierre' =>
                'confirmación del cierre documental',

            'observacion' =>
                'observación de cierre',

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Observación normalizada
    |--------------------------------------------------------------------------
    */

    public function observacionNormalizada(): ?string
    {
        $observacion = $this->validated(
            'observacion'
        );

        if ($observacion === null) {

            return null;

        }

        $observacion = trim(
            $observacion
        );

        return $observacion === ''
            ? null
            : $observacion;
    }
}