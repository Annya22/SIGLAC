@extends('layouts.app')

@section('title', 'Certificados históricos | SIGLAC')

@section('content')

<style>
    .cert-search {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .cert-search input {
        width: 100%;
        max-width: 480px;
        padding: 11px;
        border: 1px solid #d0d5dd;
        border-radius: 7px;
    }

    .cert-table {
        overflow-x: auto;
    }

    .cert-muted {
        font-size: 12px;
        color: #667085;
        margin-top: 4px;
    }

    .cert-actions {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
    }
</style>

<div class="page-header">
    <div>
        <h2>Certificados históricos</h2>
        <p>
            Registro, consulta y localización de certificados de estudios.
        </p>
    </div>

    @if(auth()->user()->hasPermission('certificados.crear'))
        <a href="{{ route('certificados.create') }}"
           class="btn btn-primary">
            + Registrar certificado
        </a>
    @endif
</div>

<div class="card">

    <form method="GET"
          action="{{ route('certificados.index') }}"
          class="cert-search">

        <input type="text"
               name="buscar"
               value="{{ $buscar }}"
               placeholder="Estudiante, DNI, código, institución, serie o año">

        <button class="btn btn-primary" type="submit">
            Buscar
        </button>

        @if($buscar !== '')
            <a href="{{ route('certificados.index') }}"
               class="btn btn-secondary">
                Limpiar
            </a>
        @endif
    </form>

    <p class="cert-muted" style="margin-bottom:15px;">
        {{ $certificados->total() }} certificado(s) encontrado(s).
    </p>

    <div class="cert-table">
        <table>
            <thead>
                <tr>
                    <th>Estudiante</th>
                    <th>Institución</th>
                    <th>Nivel</th>
                    <th>Certificado</th>
                    <th>Periodos</th>
                    <th>Ubicación</th>
                    <th>Archivo</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>

            <tbody>
                @forelse($certificados as $certificado)
                    <tr>
                        <td>
                            <strong>
                                {{ $certificado->estudiante?->apellido_paterno }}
                                {{ $certificado->estudiante?->apellido_materno }}
                                {{ $certificado->estudiante?->nombres }}
                            </strong>

                            <div class="cert-muted">
                                {{ $certificado->estudiante?->tipo_documento }}
                                {{ $certificado->estudiante?->numero_documento
                                    ?? 'Sin identificación' }}
                            </div>
                        </td>

                        <td>
                            {{ $certificado->institucionEducativa?->nombre
                                ?? 'Sin identificar' }}
                        </td>

                        <td>
                            {{ $certificado->nivel?->nombre }}
                        </td>

                        <td>
                            <strong>
                                {{ $certificado->numero_serie
                                    ?? 'Sin número de serie' }}
                            </strong>

                            <div class="cert-muted">
                                {{ $certificado->fecha_emision?->format('d/m/Y')
                                    ?? 'Sin fecha de emisión' }}
                            </div>
                        </td>

                        <td>
                            {{ $certificado->periodos_count }} periodo(s)

                            <div class="cert-muted">
                                {{ $certificado->certificado_actas_count }}
                                acta(s) vinculada(s)
                            </div>
                        </td>

                        <td>
                            @if($certificado->ubicacion)
                                {{ $certificado->ubicacion->ambiente }}

                                <div class="cert-muted">
                                    Estante:
                                    {{ $certificado->ubicacion->estante ?? '—' }}
                                    <br>
                                    Caja:
                                    {{ $certificado->ubicacion->caja ?? '—' }}
                                </div>

                                @unless($certificado->ubicacion->activo)
                                    <div class="cert-muted">Ubicación inactiva</div>
                                @endunless
                            @else
                                Sin ubicación
                            @endif
                        </td>

                        <td>
                            @if($certificado->digitalizacion?->activo)

                                @if(auth()->user()->hasPermission('digitalizaciones.descargar'))
                                    <a href="{{ route(
                                        'digitalizaciones.descargar',
                                        $certificado->digitalizacion_id
                                    ) }}" class="btn btn-secondary">
                                        Descargar
                                    </a>
                                @else
                                    Disponible
                                @endif

                            @elseif($certificado->digitalizacion)
                                Archivo inactivo
                            @else
                                Sin digitalizar
                            @endif
                        </td>

                        <td>
                            @if($certificado->activo)
                                <span class="badge badge-success">
                                    Activo
                                </span>
                            @else
                                <span class="badge badge-danger">
                                    Inactivo
                                </span>
                            @endif
                        </td>

                        <td>
                            <div class="cert-actions">

                                @if(auth()->user()->hasPermission('certificados.editar'))
                                    <a href="{{ route('certificados.edit', $certificado) }}"
                                       class="btn btn-secondary">
                                        Editar
                                    </a>
                                @endif

                                @if(auth()->user()->hasPermission('certificados.cambiar_estado'))
                                    <form method="POST"
                                          action="{{ route('certificados.cambiar-estado', $certificado) }}">

                                        @csrf
                                        @method('PATCH')

                                        <button type="submit"
                                                class="btn {{ $certificado->activo
                                                    ? 'btn-danger' : 'btn-success' }}">
                                            {{ $certificado->activo
                                                ? 'Desactivar' : 'Activar' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>

                @empty
                    <tr>
                        <td colspan="9" style="text-align:center;padding:30px;">
                            No se encontraron certificados históricos.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:20px;">
        {{ $certificados->links() }}
    </div>
</div>

@endsection