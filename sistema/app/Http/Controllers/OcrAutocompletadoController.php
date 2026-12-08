<?php

namespace App\Http\Controllers;

use App\Models\Digitalizacion;
use App\Services\Ocr\OcrAutocompletadoService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class OcrAutocompletadoController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Tipos documentales admitidos
    |--------------------------------------------------------------------------
    */

    private const TIPOS_ADMITIDOS = [
        'acta_historica',
        'acta_subsanacion',
        'certificado_historico',
    ];

    /*
    |--------------------------------------------------------------------------
    | Dependencias
    |--------------------------------------------------------------------------
    */

    public function __construct(
        private OcrAutocompletadoService $autocompletado
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Mostrar propuesta de autocompletado académico
    |--------------------------------------------------------------------------
    */

    public function show(
        Digitalizacion $digitalizacion
    ): Response|RedirectResponse {

        /*
        |--------------------------------------------------------------------------
        | Verificar usuario autorizado
        |--------------------------------------------------------------------------
        */

        $usuario = auth()->user();

        abort_unless(
            $usuario
            && $usuario->activo
            && $usuario->hasPermission('digitalizaciones.ver')
            && $usuario->hasPermission('digitalizaciones.revisar'),
            403,
            'No dispone de autorización para consultar el autocompletado académico.'
        );

        /*
        |--------------------------------------------------------------------------
        | Recuperar información documental
        |--------------------------------------------------------------------------
        */

        $datos = $digitalizacion->datos_extraidos;

        $datosValidos = is_array($datos);

        if (!$datosValidos) {

            $datos = [];

        }

        /*
        |--------------------------------------------------------------------------
        | Identificar trazabilidad existente
        |--------------------------------------------------------------------------
        |
        | La existencia de una clave de persistencia o cierre
        | constituye una señal de protección documental,
        | incluso cuando su contenido sea inconsistente.
        |
        */

        $existePersistencia = array_key_exists(
            'persistencia_academica',
            $datos
        );

        $existeCierre = array_key_exists(
            'cierre_documental',
            $datos
        );

        $persistencia = $datos['persistencia_academica']
            ?? null;

        $cierre = $datos['cierre_documental']
            ?? null;

        /*
        |--------------------------------------------------------------------------
        | Identificar estado documental protegido
        |--------------------------------------------------------------------------
        */

        $documentoProtegido =

            $existePersistencia

            || $existeCierre

            || $digitalizacion->estado_revision === 'validado';

        /*
        |--------------------------------------------------------------------------
        | Protección de documentos almacenados o cerrados
        |--------------------------------------------------------------------------
        */

        if ($documentoProtegido) {

            /*
            |--------------------------------------------------------------------------
            | Validar correspondencia de la persistencia
            |--------------------------------------------------------------------------
            */

            $revision = $datos['revision'] ?? null;

            $versionRevision = is_array($revision)
                ? ($revision['version'] ?? null)
                : null;

            $persistenciaValida =

                is_array($persistencia)

                && ($persistencia['schema_version'] ?? null) === 1

                && ($persistencia['persistido'] ?? null) === true

                && (int) ($persistencia['digitalizacion_id'] ?? 0)
                    === (int) $digitalizacion->getKey()

                && ($persistencia['tipo_documento'] ?? null)
                    === $digitalizacion->tipo_documento

                && is_string($versionRevision)

                && trim($versionRevision) !== ''

                && is_string(
                    $persistencia['revision_version'] ?? null
                )

                && hash_equals(
                    $versionRevision,
                    $persistencia['revision_version']
                )

                && is_array(
                    $persistencia['datos_academicos'] ?? null
                )

                && is_array(
                    $persistencia['datos_documentales'] ?? null
                )

                && is_array(
                    $persistencia['resultado'] ?? null
                );

            /*
            |--------------------------------------------------------------------------
            | Identificar almacenamiento pendiente de cierre
            |--------------------------------------------------------------------------
            */

            $documentoAlmacenado =

                $persistenciaValida

                && !$existeCierre

                && $digitalizacion->estado_revision
                    === 'en_revision'

                && (
                    $persistencia['cierre_documental_pendiente']
                    ?? null
                ) === true;

            /*
            |--------------------------------------------------------------------------
            | Validar correspondencia del cierre documental
            |--------------------------------------------------------------------------
            */

            $cierreValido =

                $persistenciaValida

                && is_array($cierre)

                && ($cierre['schema_version'] ?? null) === 1

                && ($cierre['cierre_definitivo'] ?? null) === true

                && ($cierre['integridad_verificada'] ?? null) === true

                && ($cierre['estado_final'] ?? null) === 'validado'

                && (int) ($cierre['digitalizacion_id'] ?? 0)
                    === (int) $digitalizacion->getKey()

                && ($cierre['tipo_documento'] ?? null)
                    === $digitalizacion->tipo_documento

                && is_string(
                    $cierre['revision_version'] ?? null
                )

                && hash_equals(
                    $versionRevision,
                    $cierre['revision_version']
                )

                && is_array(
                    $cierre['resultado'] ?? null
                );

            /*
            |--------------------------------------------------------------------------
            | Identificar documento cerrado definitivamente
            |--------------------------------------------------------------------------
            */

            $documentoCerrado =

                $cierreValido

                && $digitalizacion->estado_revision
                    === 'validado'

                && (
                    $persistencia['cierre_documental_pendiente']
                    ?? null
                ) === false;

            /*
            |--------------------------------------------------------------------------
            | Identificar inconsistencias documentales
            |--------------------------------------------------------------------------
            */

            $estadoDocumentalInconsistente =

                !$documentoAlmacenado

                && !$documentoCerrado;

            /*
            |--------------------------------------------------------------------------
            | Impedir generación de nuevas coincidencias
            | cuando la trazabilidad sea inconsistente
            |--------------------------------------------------------------------------
            */

            if ($estadoDocumentalInconsistente) {

                return redirect()
                    ->route(
                        'digitalizaciones.ocr.estado',
                        $digitalizacion
                    )
                    ->with(
                        'warning',
                        'El documento presenta información de '
                        . 'almacenamiento o cierre que requiere '
                        . 'verificación. No se generarán nuevas '
                        . 'coincidencias académicas.'
                    )
                    ->header(
                        'Cache-Control',
                        'no-store, private'
                    );

            }

            /*
            |--------------------------------------------------------------------------
            | Verificar acceso a la consulta académica
            |--------------------------------------------------------------------------
            */

            $tipoCompatible = in_array(
                $digitalizacion->tipo_documento,
                self::TIPOS_ADMITIDOS,
                true
            );

            $puedeConsultarConfirmacion =

                $tipoCompatible

                && $digitalizacion->estado_ocr === 'procesado'

                && $usuario->hasPermission('estudiantes.ver');

            /*
            |--------------------------------------------------------------------------
            | Redirigir a la consulta académica protegida
            |--------------------------------------------------------------------------
            */

            if ($puedeConsultarConfirmacion) {

                $mensaje = $documentoCerrado

                    ? 'El documento se encuentra cerrado '
                        . 'definitivamente. La información '
                        . 'académica está protegida.'

                    : 'La información académica ya fue '
                        . 'almacenada. Consulte la trazabilidad '
                        . 'y el estado del cierre documental.';

                return redirect()
                    ->route(
                        'digitalizaciones.ocr.confirmacion',
                        $digitalizacion
                    )
                    ->with(
                        'info',
                        $mensaje
                    )
                    ->header(
                        'Cache-Control',
                        'no-store, private'
                    );

            }

            /*
            |--------------------------------------------------------------------------
            | Consulta alternativa del estado OCR
            |--------------------------------------------------------------------------
            |
            | Si el usuario no dispone de autorización
            | para consultar la confirmación académica,
            | se conserva el acceso al estado documental.
            |
            */

            return redirect()
                ->route(
                    'digitalizaciones.ocr.estado',
                    $digitalizacion
                )
                ->with(
                    'warning',
                    'El documento se encuentra protegido. '
                    . 'No se pueden generar nuevas coincidencias '
                    . 'académicas.'
                )
                ->header(
                    'Cache-Control',
                    'no-store, private'
                );

        }

        /*
        |--------------------------------------------------------------------------
        | Verificar permiso de consulta de estudiantes
        |--------------------------------------------------------------------------
        |
        | La generación de coincidencias académicas implica
        | consultar información registrada de estudiantes.
        |
        | Esta autorización se verifica antes de ejecutar
        | cualquier consulta mediante el servicio.
        |
        */

        abort_unless(
            $usuario->hasPermission(
                'estudiantes.ver'
            ),
            403,
            'No dispone de autorización para consultar coincidencias de estudiantes.'
        );

        /*
        |--------------------------------------------------------------------------
        | Identificar asignaturas de la revisión documental
        |--------------------------------------------------------------------------
        */

        $revision = $datos['revision'] ?? null;

        $asignaturasRevisadas = [];

        if (
            is_array($revision)
            && array_key_exists(
                'subjects',
                $revision
            )
        ) {

            $asignaturasRevisadas =
                $revision['subjects'];

            /*
            |--------------------------------------------------------------------------
            | Verificar estructura de asignaturas
            |--------------------------------------------------------------------------
            */

            abort_unless(
                is_array($asignaturasRevisadas)
                && array_is_list(
                    $asignaturasRevisadas
                ),
                409,
                'La estructura de asignaturas revisadas es incorrecta.'
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Verificar permiso de consulta de asignaturas
        |--------------------------------------------------------------------------
        |
        | Las revisiones anteriores que no contienen
        | asignaturas mantienen su flujo académico.
        |
        | Cuando existen asignaturas revisadas, se requiere
        | autorización expresa para consultar el catálogo.
        |
        */

        if ($asignaturasRevisadas !== []) {

            abort_unless(
                $usuario->hasPermission(
                    'asignaturas.ver'
                ),
                403,
                'No dispone de autorización para consultar coincidencias de asignaturas.'
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Generar propuesta académica
        |--------------------------------------------------------------------------
        |
        | Este procedimiento se conserva exclusivamente
        | para documentos sin persistencia académica
        | ni cierre documental registrado.
        |
        | El servicio verifica nuevamente los permisos,
        | el estado documental y la estructura de revisión.
        |
        */

        try {

            $propuesta = $this->autocompletado
                ->preparar($digitalizacion);

        } catch (DomainException $exception) {

            abort(
                409,
                $exception->getMessage()
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Mostrar interfaz de autocompletado
        |--------------------------------------------------------------------------
        */

        return response()
            ->view(
                'digitalizaciones.autocompletado',
                [

                    'digitalizacion' =>
                        $digitalizacion,

                    'propuesta' =>
                        $propuesta,

                ]
            )
            ->header(
                'Cache-Control',
                'no-store, private'
            );

    }
}