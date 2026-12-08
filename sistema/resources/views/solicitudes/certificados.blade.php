@extends('layouts.app')

@section('title', 'Certificados de la solicitud | SIGLAC')

@section('content')

<style>
    .sc-card {
        margin-bottom: 20px;
    }

    .sc-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 15px;
    }

    .sc-label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        color: #475467;
        margin-bottom: 6px;
    }

    .sc-value {
        font-size: 14px;
        color: #101828;
        overflow-wrap: anywhere;
    }

    .sc-input {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid #d0d5dd;
        border-radius: 7px;
        box-sizing: border-box;
        font-size: 14px;
    }

    .sc-actions {
        display: flex;
        gap: 8px;
        align-items: center;
        flex-wrap: wrap;
        margin-top: 12px;
    }

    .sc-document {
        border: 1px solid #eaecf0;
        border-radius: 8px;
        padding: 16px;
        margin-bottom: 12px;
        background: #fff;
    }

    .sc-document h4 {
        margin: 0 0 12px;
        color: #17365d;
    }

    .sc-active,
    .sc-inactive {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: 600;
    }

    .sc-active {
        background: #dcfce7;
        color: #166534;
    }

    .sc-inactive {
        background: #f2f4f7;
        color: #475467;
    }

    .sc-notice {
        background: #eff8ff;
        border: 1px solid #b2ddff;
        color: #175cd3;
        padding: 14px;
        border-radius: 7px;
        margin-bottom: 16px;
        font-size: 13px;
    }

    .sc-success {
        background: #ecfdf3;
        color: #067647;
        padding: 14px;
        border-radius: 7px;
        margin-bottom: 16px;
    }

    .sc-error {
        background: #fef3f2;
        color: #b42318;
        padding: 14px;
        border-radius: 7px;
        margin-bottom: 16px;
    }

    .sc-empty {
        text-align: center;
        padding: 24px;
        border: 1px dashed #d0d5dd;
        border-radius: 7px;
        color: #667085;
    }

    .sc-form {
        border-top: 1px solid #eaecf0;
        padding-top: 14px;
        margin-top: 14px;
    }

    .sc-form textarea {
        resize: vertical;
        min-height: 65px;
    }

    .sc-pagination {
        margin-top: 18px;
    }

    @media (max-width: 760px) {
        .sc-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="page-header">

    <div>

        <h2>Certificados históricos de la solicitud</h2>

        <p>
            Localización, vinculación y seguimiento
            documental de certificados históricos.
        </p>

    </div>

    <a
        href="{{ route('solicitudes.show', $solicitud) }}"
        class="btn btn-secondary"
    >
        Volver a la solicitud
    </a>

</div>

@if (session('success'))

    <div class="sc-success">
        {{ session('success') }}
    </div>

@endif

@if ($errors->any())

    <div class="sc-error">

        <strong>No se pudo completar la operación.</strong>

        @foreach ($errors->all() as $error)

            <div>{{ $error }}</div>

        @endforeach

    </div>

@endif

{{-- INFORMACIÓN DE LA SOLICITUD --}}

<div class="card sc-card">

    <h3>Información de la solicitud</h3>

    <div class="sc-grid">

        <div>

            <span class="sc-label">
                Código
            </span>

            <div class="sc-value">
                {{ $solicitud->codigo }}
            </div>

        </div>

        <div>

            <span class="sc-label">
                Estado
            </span>

            <div class="sc-value">
                {{ ucfirst(str_replace('_', ' ', $solicitud->estado)) }}
            </div>

        </div>

        <div>

            <span class="sc-label">
                Periodo declarado
            </span>

            <div class="sc-value">

                {{ $solicitud->anio_inicio_declarado ?? 'Sin precisar' }}

                —

                {{ $solicitud->anio_fin_declarado ?? 'Sin precisar' }}

            </div>

        </div>

        @if ($puedeVerEstudiantes)

            <div>

                <span class="sc-label">
                    Estudiante declarado
                </span>

                <div class="sc-value">

                    {{ $solicitud->nombres_estudiante_declarados
                        ?: 'No registrado' }}

                </div>

            </div>

        @endif

        <div>

            <span class="sc-label">
                Institución declarada
            </span>

            <div class="sc-value">

                {{ $solicitud->institucion_declarada
                    ?: 'No registrada' }}

            </div>

        </div>

        <div>

            <span class="sc-label">
                Nivel declarado
            </span>

            <div class="sc-value">

                {{ $solicitud->nivel_declarado
                    ?: 'No registrado' }}

            </div>

        </div>

    </div>

</div>

@if (!$puedeVincular)

    <div class="sc-notice">

        La consulta está disponible en modo de solo lectura.
        El estado de la solicitud o los permisos asignados
        no permiten modificar los vínculos documentales.

    </div>

@endif

{{-- CERTIFICADOS VINCULADOS --}}

<div class="card sc-card">

    <h3>
        Historial de certificados vinculados
        ({{ $vinculos->total() }})
    </h3>

    @forelse ($vinculos as $vinculo)

        @php
            $certificado = $vinculo->certificado;
        @endphp

        <div class="sc-document">

            <h4>

                Certificado:

                {{ $certificado?->numero_serie
                    ?: 'Sin número de serie' }}

            </h4>

            <div class="sc-grid">

                <div>

                    <span class="sc-label">
                        Estado del vínculo
                    </span>

                    <span class="{{ $vinculo->activo
                        ? 'sc-active'
                        : 'sc-inactive' }}">

                        {{ $vinculo->activo
                            ? 'Vinculado'
                            : 'Desvinculado' }}

                    </span>

                </div>

                <div>

                    <span class="sc-label">
                        Estado del certificado
                    </span>

                    <div class="sc-value">

                        {{ $certificado?->activo
                            ? 'Activo'
                            : 'Inactivo o no disponible' }}

                    </div>

                </div>

                <div>

                    <span class="sc-label">
                        Institución educativa
                    </span>

                    <div class="sc-value">

                        {{ $certificado?->institucionEducativa?->nombre
                            ?? 'No registrada' }}

                    </div>

                </div>

                <div>

                    <span class="sc-label">
                        Nivel
                    </span>

                    <div class="sc-value">

                        {{ $certificado?->nivel?->nombre
                            ?? 'No registrado' }}

                    </div>

                </div>

                <div>

                    <span class="sc-label">
                        Fecha de emisión
                    </span>

                    <div class="sc-value">

                        {{ $certificado?->fecha_emision?->format('d/m/Y')
                            ?? 'No registrada' }}

                    </div>

                </div>

                @if ($puedeVerEstudiantes)

                    <div>

                        <span class="sc-label">
                            Estudiante titular
                        </span>

                        <div class="sc-value">

                            {{ $certificado?->estudiante?->apellido_paterno }}

                            {{ $certificado?->estudiante?->apellido_materno }}

                            {{ $certificado?->estudiante?->nombres }}

                        </div>

                    </div>

                @endif

                <div>

                    <span class="sc-label">
                        Observaciones del vínculo
                    </span>

                    <div class="sc-value">

                        {{ $vinculo->observaciones
                            ?: 'Sin observaciones' }}

                    </div>

                </div>

                <div>

                    <span class="sc-label">
                        Ubicación física
                    </span>

                    <div class="sc-value">

                        {{ $certificado?->ubicacion?->ambiente
                            ?? 'No registrada' }}

                        @if ($certificado?->ubicacion?->estante)

                            — Estante:
                            {{ $certificado->ubicacion->estante }}

                        @endif

                        @if ($certificado?->ubicacion?->caja)

                            — Caja:
                            {{ $certificado->ubicacion->caja }}

                        @endif

                    </div>

                </div>

            </div>

            {{-- DOCUMENTO DIGITALIZADO --}}

            @if (
                $puedeVerDigitalizaciones
                && $vinculo->activo
                && $certificado?->activo
                && $certificado?->digitalizacion?->activo
            )

                @php
                    $documento = $certificado->digitalizacion;
                @endphp

                <div class="sc-form">

                    <span class="sc-label">
                        Documento digitalizado
                    </span>

                    <div class="sc-value">

                        {{ $documento->nombre_original }}

                    </div>

                    <div class="sc-value">

                        OCR:
                        {{ $documento->estado_ocr }}

                        —

                        Revisión:
                        {{ $documento->estado_revision }}

                    </div>

                    <div class="sc-actions">

                        <a
                            href="{{ route(
                                'digitalizaciones.ocr.estado',
                                $documento
                            ) }}"
                            class="btn btn-secondary"
                        >
                            Consultar estado documental
                        </a>

                        @if ($puedeDescargar)

                            <a
                                href="{{ route(
                                    'digitalizaciones.descargar',
                                    $documento
                                ) }}"
                                class="btn btn-primary"
                            >
                                Descargar documento
                            </a>

                        @endif

                    </div>

                </div>

            @endif

            {{-- DESVINCULAR --}}

            @if ($puedeVincular && $vinculo->activo)

                <form
                    method="POST"
                    action="{{ route(
                        'solicitudes.certificados.desvincular',
                        [
                            'solicitud' => $solicitud,
                            'solicitudCertificado' => $vinculo,
                        ]
                    ) }}"
                    class="sc-form"
                    onsubmit="return confirm('¿Confirma la desvinculación del certificado?');"
                >

                    @csrf
                    @method('PATCH')

                    <label
                        for="motivo-{{ $vinculo->id }}"
                        class="sc-label"
                    >
                        Motivo de desvinculación
                    </label>

                    <textarea
                        id="motivo-{{ $vinculo->id }}"
                        name="motivo"
                        class="sc-input"
                        minlength="5"
                        maxlength="5000"
                        required
                    ></textarea>

                    <div class="sc-actions">

                        <button
                            type="submit"
                            class="btn btn-secondary"
                        >
                            Desvincular certificado
                        </button>

                    </div>

                </form>

            @endif

        </div>

    @empty

        <div class="sc-empty">

            No existen certificados vinculados a esta solicitud.

        </div>

    @endforelse

    @if ($vinculos->hasPages())

        <div class="sc-pagination">
            {{ $vinculos->links() }}
        </div>

    @endif

</div>

{{-- BÚSQUEDA DE CERTIFICADOS --}}

<div class="card sc-card">

    <h3>Buscar certificados históricos</h3>

    <div class="sc-notice">

        La búsqueda considera los registros académicos
        identificados en la solicitud. Los datos declarados
        por el solicitante se conservan sin modificaciones.

    </div>

    <form
        method="GET"
        action="{{ route(
            'solicitudes.certificados.index',
            $solicitud
        ) }}"
    >

        <label
            for="buscar"
            class="sc-label"
        >
            Criterio de búsqueda
        </label>

        <input
            type="text"
            id="buscar"
            name="buscar"
            value="{{ $buscar }}"
            class="sc-input"
            maxlength="250"
            placeholder="{{ $puedeVerEstudiantes
                ? 'Número de serie, institución, estudiante o DNI'
                : 'Número de serie o institución' }}"
        >

        <div class="sc-actions">

            <button
                type="submit"
                class="btn btn-primary"
            >
                Buscar certificados
            </button>

            <a
                href="{{ route(
                    'solicitudes.certificados.index',
                    $solicitud
                ) }}"
                class="btn btn-secondary"
            >
                Limpiar búsqueda
            </a>

        </div>

    </form>

</div>

{{-- RESULTADOS DISPONIBLES --}}

<div class="card sc-card">

    <h3>
        Certificados disponibles
        ({{ $certificados->total() }})
    </h3>

    @forelse ($certificados as $certificado)

        <div class="sc-document">

            <h4>

                Certificado:

                {{ $certificado->numero_serie
                    ?: 'Sin número de serie' }}

            </h4>

            <div class="sc-grid">

                @if ($puedeVerEstudiantes)

                    <div>

                        <span class="sc-label">
                            Estudiante
                        </span>

                        <div class="sc-value">

                            {{ $certificado->estudiante?->apellido_paterno }}

                            {{ $certificado->estudiante?->apellido_materno }}

                            {{ $certificado->estudiante?->nombres }}

                        </div>

                    </div>

                    <div>

                        <span class="sc-label">
                            Documento de identidad
                        </span>

                        <div class="sc-value">

                            {{ $certificado->estudiante?->numero_documento
                                ?? 'No registrado' }}

                        </div>

                    </div>

                @endif

                <div>

                    <span class="sc-label">
                        Institución
                    </span>

                    <div class="sc-value">

                        {{ $certificado->institucionEducativa?->nombre
                            ?? 'No registrada' }}

                    </div>

                </div>

                <div>

                    <span class="sc-label">
                        Nivel educativo
                    </span>

                    <div class="sc-value">

                        {{ $certificado->nivel?->nombre
                            ?? 'No registrado' }}

                    </div>

                </div>

                <div>

                    <span class="sc-label">
                        Fecha de emisión
                    </span>

                    <div class="sc-value">

                        {{ $certificado->fecha_emision?->format('d/m/Y')
                            ?? 'No registrada' }}

                    </div>

                </div>

            </div>

            @if (
                $puedeVerDigitalizaciones
                && $certificado->digitalizacion?->activo
            )

                <div class="sc-form">

                    <span class="sc-label">
                        Documento digitalizado disponible
                    </span>

                    <div class="sc-value">

                        {{ $certificado->digitalizacion->nombre_original }}

                    </div>

                    <div class="sc-actions">

                        <a
                            href="{{ route(
                                'digitalizaciones.ocr.estado',
                                $certificado->digitalizacion
                            ) }}"
                            class="btn btn-secondary"
                        >
                            Consultar documento
                        </a>

                        @if ($puedeDescargar)

                            <a
                                href="{{ route(
                                    'digitalizaciones.descargar',
                                    $certificado->digitalizacion
                                ) }}"
                                class="btn btn-primary"
                            >
                                Descargar
                            </a>

                        @endif

                    </div>

                </div>

            @endif

            @if ($puedeVincular)

                <form
                    method="POST"
                    action="{{ route(
                        'solicitudes.certificados.store',
                        $solicitud
                    ) }}"
                    class="sc-form"
                    onsubmit="return confirm('¿Confirma la vinculación del certificado a esta solicitud?');"
                >

                    @csrf

                    <input
                        type="hidden"
                        name="certificado_id"
                        value="{{ $certificado->id }}"
                    >

                    <label
                        for="observaciones-{{ $certificado->id }}"
                        class="sc-label"
                    >
                        Observaciones de la vinculación
                    </label>

                    <textarea
                        id="observaciones-{{ $certificado->id }}"
                        name="observaciones"
                        class="sc-input"
                        maxlength="5000"
                        placeholder="Indique el aporte documental del certificado."
                    ></textarea>

                    <div class="sc-actions">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
                            Vincular certificado
                        </button>

                    </div>

                </form>

            @endif

        </div>

    @empty

        <div class="sc-empty">

            No se encontraron certificados disponibles
            que coincidan con los criterios de búsqueda.

        </div>

    @endforelse

    @if ($certificados->hasPages())

        <div class="sc-pagination">

            {{ $certificados->links() }}

        </div>

    @endif

</div>

@endsection