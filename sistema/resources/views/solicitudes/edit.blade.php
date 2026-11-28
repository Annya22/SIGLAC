@extends('layouts.app')

@section('title', 'Editar solicitud | SIGLAC')

@section('content')

<style>
    .form-card {
        max-width: 1050px;
    }

    .section-box {
        border: 1px solid #eaecf0;
        border-radius: 9px;
        padding: 20px;
        margin-bottom: 22px;
        background: #ffffff;
    }

    .section-title {
        margin: 0 0 6px 0;
        color: #17365d;
        font-size: 16px;
    }

    .section-description {
        margin: 0 0 20px 0;
        color: #667085;
        font-size: 13px;
        line-height: 1.5;
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px;
    }

    .form-group {
        margin-bottom: 18px;
    }

    .form-group label {
        display: block;
        margin-bottom: 7px;
        font-size: 13px;
        font-weight: 600;
        color: #344054;
    }

    .form-control {
        width: 100%;
        padding: 11px 12px;
        border: 1px solid #d0d5dd;
        border-radius: 7px;
        background: #ffffff;
        font-size: 14px;
        outline: none;
        box-sizing: border-box;
    }

    .form-control:focus {
        border-color: #17365d;
    }

    .readonly-value {
        padding: 11px 12px;
        border: 1px solid #eaecf0;
        border-radius: 7px;
        background: #f9fafb;
        color: #475467;
        font-size: 14px;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .info-box {
        padding: 14px 16px;
        border: 1px solid #b2ddff;
        border-radius: 8px;
        background: #eff8ff;
        color: #175cd3;
        font-size: 13px;
        line-height: 1.6;
        margin-bottom: 22px;
    }

    .request-summary {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 18px;
        flex-wrap: wrap;
        padding: 16px;
        margin-bottom: 22px;
        border: 1px solid #eaecf0;
        border-radius: 8px;
        background: #f9fafb;
    }

    .request-code {
        color: #17365d;
        font-size: 18px;
        font-weight: 700;
    }

    .request-date {
        margin-top: 5px;
        color: #667085;
        font-size: 12px;
    }

    .status-badge {
        display: inline-block;
        padding: 7px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 700;
    }

    .status-search {
        background: #eff8ff;
        color: #175cd3;
    }

    .status-observed {
        background: #fffaeb;
        color: #b54708;
    }

    .error-text {
        color: #b42318;
        font-size: 12px;
        margin-top: 6px;
    }

    .help-text {
        margin-top: 6px;
        color: #667085;
        font-size: 12px;
        line-height: 1.5;
    }

    .form-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 22px;
    }

    @media (max-width: 800px) {
        .form-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

@php
    $estadoTexto = match ($solicitud->estado) {
        'en_busqueda' => 'En búsqueda',
        'observada' => 'Observada',
        'atendida' => 'Atendida',
        'no_localizada' => 'No localizada',
        default => ucfirst($solicitud->estado),
    };

    $estadoClase = match ($solicitud->estado) {
        'en_busqueda' => 'status-search',
        'observada' => 'status-observed',
        default => '',
    };

    $desaprobadoTexto = match ($solicitud->declara_desaprobado) {
        'si' => 'Sí',
        'no' => 'No',
        'no_precisa' => 'No precisa',
        default => 'No precisa',
    };

    $anioInicio = $solicitud->anio_inicio_declarado;
    $anioFin = $solicitud->anio_fin_declarado;

    if ($anioInicio && $anioFin) {
        $periodoDeclarado = $anioInicio === $anioFin
            ? (string) $anioInicio
            : "{$anioInicio} - {$anioFin}";
    } elseif ($anioInicio) {
        $periodoDeclarado = "Desde {$anioInicio}";
    } elseif ($anioFin) {
        $periodoDeclarado = "Hasta {$anioFin}";
    } else {
        $periodoDeclarado = 'No precisado';
    }
@endphp

<div class="page-header">

    <div>
        <h2>Editar solicitud</h2>

        <p>
            Actualice los registros identificados durante
            el proceso de búsqueda documental.
        </p>
    </div>

    <a
        href="{{ route('solicitudes.show', $solicitud) }}"
        class="btn btn-secondary"
    >
        Volver al detalle
    </a>

</div>

<div class="card form-card">

    {{-- RESUMEN DE LA SOLICITUD --}}

    <div class="request-summary">

        <div>

            <div class="request-code">
                {{ $solicitud->codigo }}
            </div>

            <div class="request-date">
                Fecha de ingreso:

                {{ $solicitud->fecha_ingreso?->format('d/m/Y H:i') ?? 'No registrada' }}
            </div>

        </div>

        <span class="status-badge {{ $estadoClase }}">
            {{ $estadoTexto }}
        </span>

    </div>

    <div class="info-box">

        <strong>Conservación de la información original</strong>

        <div>
            Los datos del solicitante y la información declarada
            se muestran únicamente como referencia.
            En este formulario solo se pueden actualizar los
            registros identificados en SIGLAC.
        </div>

    </div>

    @if ($errors->any())

        <div class="alert alert-error">
            Revise los campos señalados antes de guardar los cambios.
        </div>

    @endif

    <form
        method="POST"
        action="{{ route('solicitudes.update', $solicitud) }}"
    >
        @csrf
        @method('PUT')

        {{-- DATOS DEL SOLICITANTE --}}

        <div class="section-box">

            <h3 class="section-title">
                1. Datos del solicitante
            </h3>

            <p class="section-description">
                Información registrada originalmente al recibir
                la solicitud.
            </p>

            <div class="form-grid">

                <div class="form-group">

                    <label>Nombres y apellidos</label>

                    <div class="readonly-value">

                        {{ $solicitud->nombres_solicitante }}
                        {{ $solicitud->apellidos_solicitante }}

                    </div>

                </div>

                <div class="form-group">

                    <label>Documento de identidad</label>

                    <div class="readonly-value">

                        @if ($solicitud->numero_documento)

                            {{ $solicitud->tipo_documento ?: 'Documento' }}
                            {{ $solicitud->numero_documento }}

                        @else

                            No registrado

                        @endif

                    </div>

                </div>

                <div class="form-group">

                    <label>Celular</label>

                    <div class="readonly-value">
                        {{ $solicitud->celular ?: 'No registrado' }}
                    </div>

                </div>

                <div class="form-group">

                    <label>Correo electrónico</label>

                    <div class="readonly-value">
                        {{ $solicitud->correo ?: 'No registrado' }}
                    </div>

                </div>

            </div>

        </div>

        {{-- INFORMACIÓN DECLARADA --}}

        <div class="section-box">

            <h3 class="section-title">
                2. Información declarada para la búsqueda
            </h3>

            <p class="section-description">
                Estos datos permanecen intactos para conservar
                la información originalmente proporcionada.
            </p>

            <div class="form-group">

                <label>Estudiante declarado</label>

                <div class="readonly-value">
                    {{ $solicitud->nombres_estudiante_declarados ?: 'No precisado' }}
                </div>

            </div>

            <div class="form-grid">

                <div class="form-group">

                    <label>Institución educativa declarada</label>

                    <div class="readonly-value">
                        {{ $solicitud->institucion_declarada ?: 'No precisada' }}
                    </div>

                </div>

                <div class="form-group">

                    <label>Nivel declarado</label>

                    <div class="readonly-value">
                        {{ $solicitud->nivel_declarado ?: 'No precisado' }}
                    </div>

                </div>

                <div class="form-group">

                    <label>Periodo declarado</label>

                    <div class="readonly-value">
                        {{ $periodoDeclarado }}
                    </div>

                </div>

                <div class="form-group">

                    <label>¿Declara cursos desaprobados?</label>

                    <div class="readonly-value">
                        {{ $desaprobadoTexto }}
                    </div>

                </div>

            </div>

            <div class="form-group">

                <label>Observaciones iniciales</label>

                <div
                    class="readonly-value"
                    style="white-space: pre-wrap;"
                >{{ $solicitud->observaciones ?: 'Sin observaciones registradas.' }}</div>

            </div>

        </div>

        {{-- REGISTROS IDENTIFICADOS --}}

        <div class="section-box">

            <h3 class="section-title">
                3. Actualizar registros identificados
            </h3>

            <p class="section-description">
                Seleccione los registros encontrados durante
                la búsqueda y verificación de la documentación
                histórica.
            </p>

            {{-- ESTUDIANTE --}}

            <div class="form-group">

                <label for="estudiante_id">
                    Estudiante identificado
                </label>

                <select
                    id="estudiante_id"
                    name="estudiante_id"
                    class="form-control"
                >

                    <option value="">
                        Todavía no identificado
                    </option>

                    @foreach ($estudiantes as $estudiante)

                        <option
                            value="{{ $estudiante->id }}"
                            @selected(
                                (string) old(
                                    'estudiante_id',
                                    $solicitud->estudiante_id
                                ) === (string) $estudiante->id
                            )
                        >

                            {{ $estudiante->apellido_paterno }}

                            @if ($estudiante->apellido_materno)
                                {{ $estudiante->apellido_materno }}
                            @endif

                            {{ $estudiante->nombres }}

                            @if ($estudiante->numero_documento)
                                - {{ $estudiante->numero_documento }}
                            @endif

                            @if (!$estudiante->activo)
                                (Inactivo)
                            @endif

                        </option>

                    @endforeach

                </select>

                <div class="help-text">
                    Seleccione al estudiante únicamente cuando
                    exista información suficiente para identificarlo.
                </div>

                @error('estudiante_id')

                    <div class="error-text">
                        {{ $message }}
                    </div>

                @enderror

            </div>

            <div class="form-grid">

                {{-- INSTITUCIÓN EDUCATIVA --}}

                <div class="form-group">

                    <label for="institucion_educativa_id">
                        Institución educativa identificada
                    </label>

                    <select
                        id="institucion_educativa_id"
                        name="institucion_educativa_id"
                        class="form-control"
                    >

                        <option value="">
                            Todavía no identificada
                        </option>

                        @foreach ($instituciones as $institucion)

                            <option
                                value="{{ $institucion->id }}"
                                @selected(
                                    (string) old(
                                        'institucion_educativa_id',
                                        $solicitud->institucion_educativa_id
                                    ) === (string) $institucion->id
                                )
                            >

                                {{ $institucion->nombre }}

                                @if (!$institucion->activo)
                                    (Inactiva)
                                @endif

                            </option>

                        @endforeach

                    </select>

                    <div class="help-text">
                        Institución educativa identificada
                        mediante los registros disponibles.
                    </div>

                    @error('institucion_educativa_id')

                        <div class="error-text">
                            {{ $message }}
                        </div>

                    @enderror

                </div>

                {{-- NIVEL EDUCATIVO --}}

                <div class="form-group">

                    <label for="nivel_id">
                        Nivel educativo identificado
                    </label>

                    <select
                        id="nivel_id"
                        name="nivel_id"
                        class="form-control"
                    >

                        <option value="">
                            Todavía no identificado
                        </option>

                        @foreach ($niveles as $nivel)

                            <option
                                value="{{ $nivel->id }}"
                                @selected(
                                    (string) old(
                                        'nivel_id',
                                        $solicitud->nivel_id
                                    ) === (string) $nivel->id
                                )
                            >

                                {{ $nivel->nombre }}

                                @if (!$nivel->activo)
                                    (Inactivo)
                                @endif

                            </option>

                        @endforeach

                    </select>

                    <div class="help-text">
                        Nivel educativo correspondiente a la
                        documentación identificada.
                    </div>

                    @error('nivel_id')

                        <div class="error-text">
                            {{ $message }}
                        </div>

                    @enderror

                </div>

            </div>

        </div>

        {{-- ACCIONES --}}

        <div class="form-actions">

            <button
                type="submit"
                class="btn btn-primary"
            >
                Guardar cambios
            </button>

            <a
                href="{{ route('solicitudes.show', $solicitud) }}"
                class="btn btn-secondary"
            >
                Cancelar
            </a>

        </div>

    </form>

</div>

@endsection