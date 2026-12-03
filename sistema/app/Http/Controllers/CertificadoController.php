<?php

namespace App\Http\Controllers;

use App\Models\Acta;
use App\Models\Certificado;
use App\Models\Digitalizacion;
use App\Models\Estudiante;
use App\Models\Grado;
use App\Models\InstitucionEducativa;
use App\Models\Nivel;
use App\Models\Ubicacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CertificadoController extends Controller
{
    public function index(Request $request)
    {
        $buscar = trim((string) $request->input('buscar', ''));

        $certificados = Certificado::query()
            ->with([
                'estudiante',
                'institucionEducativa',
                'nivel',
                'ubicacion',
                'digitalizacion:id,nombre_original,activo',
            ])
            ->withCount([
                'periodos' => fn ($q) => $q->where('activo', true),
                'certificadoActas' => fn ($q) => $q->where('activo', true),
            ])
            ->when($buscar !== '', function ($query) use ($buscar) {
                $query->where(function ($q) use ($buscar) {
                    $q->where('numero_serie', 'like', "%{$buscar}%")
                        ->orWhereHas('estudiante', function ($e) use ($buscar) {
                            $e->where('numero_documento', 'like', "%{$buscar}%")
                                ->orWhere('apellido_paterno', 'like', "%{$buscar}%")
                                ->orWhere('apellido_materno', 'like', "%{$buscar}%")
                                ->orWhere('nombres', 'like', "%{$buscar}%")
                                ->orWhereRaw(
                                    "CONCAT_WS(' ', apellido_paterno, apellido_materno, nombres) LIKE ?",
                                    ["%{$buscar}%"]
                                );
                        })
                        ->orWhereHas('institucionEducativa', function ($ie) use ($buscar) {
                            $ie->where('nombre', 'like', "%{$buscar}%")
                                ->orWhere('codigo_modular', 'like', "%{$buscar}%");
                        })
                        ->orWhereHas('periodos', function ($p) use ($buscar) {
                            $p->where('activo', true)
                                ->where('anio', 'like', "%{$buscar}%");
                        })
                        ->orWhereHas('nivel', function ($n) use ($buscar) {
                            $n->where('nombre', 'like', "%{$buscar}%");
                        });
                });
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view(
            'certificados.index',
            compact('certificados', 'buscar')
        );
    }

    public function create()
    {
        return $this->formulario(new Certificado());
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);

        DB::transaction(function () use ($datos) {

            $certificado = Certificado::create([
                ...$this->datosPrincipales($datos),
                'activo' => true,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            $this->guardarRelaciones($certificado, $datos);
        });

        return redirect()
            ->route('certificados.index')
            ->with('success', 'Certificado histórico registrado correctamente.');
    }

    public function edit(Certificado $certificado)
    {
        return $this->formulario($certificado);
    }

    public function update(
        Request $request,
        Certificado $certificado
    ) {
        $datos = $this->validar($request, $certificado);

        DB::transaction(function () use ($certificado, $datos) {

            $certificado = Certificado::query()
                ->lockForUpdate()
                ->findOrFail($certificado->id);

            $certificado->update([
                ...$this->datosPrincipales($datos),
                'updated_by' => Auth::id(),
            ]);

            $this->guardarRelaciones($certificado, $datos);
        });

        return redirect()
            ->route('certificados.index')
            ->with('success', 'Certificado actualizado correctamente.');
    }

    public function cambiarEstado(Certificado $certificado)
    {
        $certificado->update([
            'activo' => ! $certificado->activo,
            'updated_by' => Auth::id(),
        ]);

        return back()->with(
            'success',
            $certificado->activo
                ? 'Certificado activado correctamente.'
                : 'Certificado desactivado correctamente.'
        );
    }

    private function formulario(Certificado $certificado)
    {
        $estudiantes = Estudiante::query()
            ->where('activo', true)
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->orderBy('nombres')
            ->get();

        $instituciones = InstitucionEducativa::query()
            ->where('activo', true)
            ->orderBy('nombre')
            ->get();

        $niveles = Nivel::query()
            ->where('activo', true)
            ->orderBy('orden')
            ->get();

        $grados = Grado::query()
            ->where('activo', true)
            ->orderBy('orden')
            ->get();

        $ubicaciones = Ubicacion::query()
            ->where('activo', true)
            ->orderBy('ambiente')
            ->orderBy('estante')
            ->orderBy('caja')
            ->get();

        $digitalizaciones = Digitalizacion::query()
            ->where('activo', true)
            ->where('tipo_documento', 'certificado_historico')
            ->where(function ($q) use ($certificado) {
                $q->whereNotIn(
                    'id',
                    Certificado::query()
                        ->whereNotNull('digitalizacion_id')
                        ->select('digitalizacion_id')
                );

                if ($certificado->digitalizacion_id) {
                    $q->orWhere('id', $certificado->digitalizacion_id);
                }
            })
            ->orderByDesc('id')
            ->get(['id', 'nombre_original']);

        $actas = Acta::query()
            ->where('activo', true)
            ->with([
                'institucionEducativa',
                'actaEstudiantes' => fn ($q) => $q->where('activo', true),
            ])
            ->orderByDesc('anio')
            ->orderByDesc('id')
            ->get();

        $periodos = $certificado->exists
            ? $certificado->periodos()
                ->where('activo', true)
                ->orderBy('anio')
                ->get()
                ->toArray()
            : [];

        $actasSeleccionadas = $certificado->exists
            ? $certificado->certificadoActas()
                ->where('activo', true)
                ->pluck('acta_id')
                ->toArray()
            : [];

        return view('certificados.form', compact(
            'certificado',
            'estudiantes',
            'instituciones',
            'niveles',
            'grados',
            'ubicaciones',
            'digitalizaciones',
            'actas',
            'periodos',
            'actasSeleccionadas'
        ));
    }

    private function validar(
        Request $request,
        ?Certificado $certificado = null
    ): array {
        $datos = $request->validate([
            'estudiante_id' => [
                'required',
                'integer',
                Rule::exists('estudiantes', 'id')
                    ->where('activo', true),
            ],

            'institucion_educativa_id' => [
                'nullable',
                'integer',
                Rule::exists('instituciones_educativas', 'id')
                    ->where('activo', true),
            ],

            'nivel_id' => [
                'required',
                'integer',
                Rule::exists('niveles', 'id')
                    ->where('activo', true),
            ],

            'ubicacion_id' => [
                'nullable',
                'integer',
                Rule::exists('ubicaciones', 'id')
                    ->where('activo', true),
            ],

            'digitalizacion_id' => [
                'nullable',
                'integer',
                Rule::exists('digitalizaciones', 'id')
                    ->where('activo', true)
                    ->where('tipo_documento', 'certificado_historico'),
                Rule::unique('certificados', 'digitalizacion_id')
                    ->ignore($certificado?->id),
            ],

            'numero_serie' => [
                'nullable',
                'string',
                'max:100',
            ],

            'fecha_emision' => [
                'nullable',
                'date',
                'before_or_equal:today',
            ],

            'observaciones' => [
                'nullable',
                'string',
                'max:10000',
            ],

            'periodos' => [
                'nullable',
                'array',
                'max:30',
            ],

            'periodos.*.grado_id' => [
                'nullable',
                'integer',
                Rule::exists('grados', 'id')
                    ->where('activo', true),
            ],

            'periodos.*.anio' => [
                'nullable',
                'integer',
                'min:1800',
                'max:' . now()->year,
            ],

            'periodos.*.observaciones' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'acta_ids' => [
                'nullable',
                'array',
                'max:100',
            ],

            'acta_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('actas', 'id')
                    ->where('activo', true),
            ],
        ]);

        $periodosValidos = [];
        $claves = [];

        foreach ($datos['periodos'] ?? [] as $indice => $periodo) {

            $gradoId = $periodo['grado_id'] ?? null;
            $anio = $periodo['anio'] ?? null;

            if (! $gradoId && ! $anio) {

                if (! empty($periodo['observaciones'])) {
                    throw ValidationException::withMessages([
                        "periodos.$indice.grado_id" =>
                            'Indique el grado y año del periodo observado.',
                    ]);
                }

                continue;
            }

            if (! $gradoId || ! $anio) {
                throw ValidationException::withMessages([
                    "periodos.$indice.grado_id" =>
                        'Debe completar el grado y el año académico.',
                ]);
            }

            $gradoValido = Grado::query()
                ->whereKey($gradoId)
                ->where('nivel_id', $datos['nivel_id'])
                ->where('activo', true)
                ->exists();

            if (! $gradoValido) {
                throw ValidationException::withMessages([
                    "periodos.$indice.grado_id" =>
                        'El grado no corresponde al nivel seleccionado.',
                ]);
            }

            $clave = (int) $gradoId . '-' . (int) $anio;

            if (isset($claves[$clave])) {
                throw ValidationException::withMessages([
                    "periodos.$indice.anio" =>
                        'El periodo académico está duplicado.',
                ]);
            }

            $claves[$clave] = true;
            $periodosValidos[] = $periodo;
        }

        $datos['periodos'] = $periodosValidos;

        foreach ($datos['acta_ids'] ?? [] as $actaId) {

            $actaValida = Acta::query()
                ->whereKey($actaId)
                ->where('activo', true)
                ->where('nivel_id', $datos['nivel_id'])
                ->whereHas('actaEstudiantes', function ($q) use ($datos) {
                    $q->where('estudiante_id', $datos['estudiante_id'])
                        ->where('activo', true);
                })
                ->exists();

            if (! $actaValida) {
                throw ValidationException::withMessages([
                    'acta_ids' =>
                        'Las actas deben corresponder al estudiante y nivel seleccionados.',
                ]);
            }
        }

        return $datos;
    }

    private function datosPrincipales(array $datos): array
    {
        return [
            'estudiante_id' => $datos['estudiante_id'],
            'institucion_educativa_id' =>
                $datos['institucion_educativa_id'] ?? null,
            'nivel_id' => $datos['nivel_id'],
            'ubicacion_id' => $datos['ubicacion_id'] ?? null,
            'digitalizacion_id' => $datos['digitalizacion_id'] ?? null,
            'numero_serie' => $datos['numero_serie'] ?? null,
            'fecha_emision' => $datos['fecha_emision'] ?? null,
            'observaciones' => $datos['observaciones'] ?? null,
        ];
    }

    private function guardarRelaciones(
        Certificado $certificado,
        array $datos
    ): void {
        $usuarioId = Auth::id();

        // Conservamos el historial de relaciones desactivadas.

        $certificado->periodos()
            ->where('activo', true)
            ->update([
                'activo' => false,
                'updated_by' => $usuarioId,
            ]);

        foreach ($datos['periodos'] ?? [] as $periodo) {

            $registro = $certificado->periodos()->firstOrNew([
                'grado_id' => $periodo['grado_id'],
                'anio' => $periodo['anio'],
            ]);

            if (! $registro->exists) {
                $registro->created_by = $usuarioId;
            }

            $registro->observaciones =
                $periodo['observaciones'] ?? null;

            $registro->activo = true;
            $registro->updated_by = $usuarioId;
            $registro->save();
        }

        $certificado->certificadoActas()
            ->where('activo', true)
            ->update([
                'activo' => false,
                'updated_by' => $usuarioId,
            ]);

        foreach ($datos['acta_ids'] ?? [] as $actaId) {

            $registro = $certificado->certificadoActas()->firstOrNew([
                'acta_id' => $actaId,
            ]);

            if (! $registro->exists) {
                $registro->created_by = $usuarioId;
            }

            $registro->activo = true;
            $registro->updated_by = $usuarioId;
            $registro->save();
        }
    }
}