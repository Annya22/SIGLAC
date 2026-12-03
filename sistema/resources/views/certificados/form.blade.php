@extends('layouts.app')

@section('title', 'Registro de certificado | SIGLAC')

@section('content')

<style>
    .cf-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px;
    }

    .cf-group {
        margin-bottom: 16px;
    }

    .cf-group label {
        display: block;
        font-weight: 600;
        color: #344054;
        font-size: 14px;
        margin-bottom: 7px;
    }

    .cf-control {
        width: 100%;
        padding: 11px;
        border: 1px solid #d0d5dd;
        border-radius: 7px;
        background: #fff;
        font-size: 14px;
    }

    .cf-control:focus {
        outline: none;
        border-color: #17365d;
    }

    .cf-section {
        margin-bottom: 22px;
    }

    .cf-title {
        font-size: 16px;
        color: #17365d;
        margin-bottom: 18px;
    }

    .cf-help {
        font-size: 12px;
        color: #667085;
        line-height: 1.5;
        margin-top: 6px;
    }

    .cf-periodo {
        display: grid;
        grid-template-columns: 1fr 110px 1.5fr auto;
        gap: 10px;
        align-items: end;
        border-bottom: 1px solid #eaecf0;
        padding: 12px 0;
    }

    .cf-error {
        padding: 15px;
        background: #fef3f2;
        color: #b42318;
        border: 1px solid #fecdca;
        border-radius: 8px;
        margin-bottom: 18px;
    }

    .cf-error ul {
        padding-left: 18px;
    }

    .cf-info {
        padding: 14px;
        background: #eff8ff;
        color: #1849a9;
        border-radius: 7px;
        margin-bottom: 20px;
        font-size: 13px;
    }

    @media(max-width:800px) {
        .cf-grid, .cf-periodo {
            grid-template-columns: 1fr;
        }
    }
</style>

@php
    $editando = $certificado->exists;

    $filasPeriodos = old(
        'periodos',
        session()->hasOldInput() ? [] : $periodos
    );

    $seleccionActas = array_map(
        'intval',
        old(
            'acta_ids',
            session()->hasOldInput() ? [] : $actasSeleccionadas
        )
    );
@endphp

<div class="page-header">
    <div>
        <h2>
            {{ $editando
                ? 'Editar certificado histórico'
                : 'Registrar certificado histórico' }}
        </h2>

        <p>
            Gestión de información documental y antecedentes académicos.
        </p>
    </div>

    <a href="{{ route('certificados.index') }}"
       class="btn btn-secondary">
        Volver
    </a>
</div>

@if($errors->any())
    <div class="cf-error">
        <strong>Revise la información ingresada:</strong>
        <ul>
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="cf-info">
    El registro manual no requiere OCR ni conexión con AWS.
    El documento digitalizado y las actas relacionadas son opcionales.
</div>

<form method="POST"
      action="{{ $editando
        ? route('certificados.update', $certificado)
        : route('certificados.store') }}">

    @csrf

    @if($editando)
        @method('PUT')
    @endif

    <div class="card cf-section">

        <h3 class="cf-title">1. Datos generales</h3>

        <div class="cf-grid">

            <div class="cf-group">
                <label for="estudiante_id">Estudiante *</label>

                <select id="estudiante_id"
                        name="estudiante_id"
                        class="cf-control"
                        required>

                    <option value="">Seleccione un estudiante</option>

                    @foreach($estudiantes as $estudiante)
                        <option value="{{ $estudiante->id }}"
                            @selected(old(
                                'estudiante_id',
                                $certificado->estudiante_id
                            ) == $estudiante->id)>

                            {{ $estudiante->apellido_paterno }}
                            {{ $estudiante->apellido_materno }}
                            {{ $estudiante->nombres }}

                            @if($estudiante->numero_documento)
                                — {{ $estudiante->numero_documento }}
                            @endif
                        </option>
                    @endforeach
                </select>

                <div class="cf-help">
                    Si el estudiante no existe, regístrelo primero
                    en Datos académicos.
                </div>
            </div>

            <div class="cf-group">
                <label>Institución educativa</label>

                <select name="institucion_educativa_id"
                        class="cf-control">

                    <option value="">Sin identificar</option>

                    @foreach($instituciones as $institucion)
                        <option value="{{ $institucion->id }}"
                            @selected(old(
                                'institucion_educativa_id',
                                $certificado->institucion_educativa_id
                            ) == $institucion->id)>

                            {{ $institucion->nombre }}

                            @if($institucion->codigo_modular)
                                — {{ $institucion->codigo_modular }}
                            @endif
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="cf-group">
                <label for="nivel_id">Nivel o ciclo educativo *</label>

                <select id="nivel_id"
                        name="nivel_id"
                        class="cf-control"
                        required>

                    <option value="">Seleccione un nivel</option>

                    @foreach($niveles as $nivel)
                        <option value="{{ $nivel->id }}"
                            @selected(old(
                                'nivel_id',
                                $certificado->nivel_id
                            ) == $nivel->id)>

                            {{ $nivel->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="cf-group">
                <label>Número de serie</label>

                <input type="text"
                       name="numero_serie"
                       maxlength="100"
                       value="{{ old(
                           'numero_serie',
                           $certificado->numero_serie
                       ) }}"
                       class="cf-control">
            </div>

            <div class="cf-group">
                <label>Fecha de emisión</label>

                <input type="date"
                       name="fecha_emision"
                       max="{{ now()->format('Y-m-d') }}"
                       value="{{ old(
                           'fecha_emision',
                           $certificado->fecha_emision?->format('Y-m-d')
                       ) }}"
                       class="cf-control">
            </div>

            <div class="cf-group">
                <label>Ubicación física</label>

                <select name="ubicacion_id"
                        class="cf-control">

                    <option value="">Pendiente de ubicación</option>

                    @foreach($ubicaciones as $ubicacion)
                        <option value="{{ $ubicacion->id }}"
                            @selected(old(
                                'ubicacion_id',
                                $certificado->ubicacion_id
                            ) == $ubicacion->id)>

                            {{ $ubicacion->ambiente }}
                            / Estante: {{ $ubicacion->estante ?? '—' }}
                            / Caja: {{ $ubicacion->caja ?? '—' }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="card cf-section">

        <h3 class="cf-title">2. Periodos académicos</h3>

        <p class="cf-help">
            Agregue los grados y años que figuran en el certificado.
            No es obligatorio completar periodos que no sean legibles.
        </p>

        <div id="periodos">

            @foreach($filasPeriodos as $i => $periodo)
                <div class="cf-periodo">

                    <div class="cf-group">
                        <label>Grado</label>

                        <select name="periodos[{{ $i }}][grado_id]"
                                class="cf-control grado-periodo">

                            <option value="">Seleccione</option>

                            @foreach($grados as $grado)
                                <option value="{{ $grado->id }}"
                                        data-nivel="{{ $grado->nivel_id }}"
                                        @selected(
                                            ($periodo['grado_id'] ?? null)
                                            == $grado->id
                                        )>
                                    {{ $grado->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="cf-group">
                        <label>Año</label>

                        <input type="number"
                               name="periodos[{{ $i }}][anio]"
                               min="1800"
                               max="{{ now()->year }}"
                               value="{{ $periodo['anio'] ?? '' }}"
                               class="cf-control">
                    </div>

                    <div class="cf-group">
                        <label>Observaciones</label>

                        <input type="text"
                               name="periodos[{{ $i }}][observaciones]"
                               maxlength="1000"
                               value="{{ $periodo['observaciones'] ?? '' }}"
                               class="cf-control">
                    </div>

                    <div class="cf-group">
                        <button type="button"
                                class="btn btn-danger quitar-periodo">
                            Quitar
                        </button>
                    </div>

                </div>
            @endforeach
        </div>

        <button type="button"
                id="agregar-periodo"
                class="btn btn-secondary"
                style="margin-top:15px;">
            + Agregar periodo
        </button>
    </div>

    <div class="card cf-section">

        <h3 class="cf-title">3. Documentos relacionados</h3>

        <div class="cf-group">
            <label>Certificado digitalizado</label>

            <select name="digitalizacion_id"
                    class="cf-control">

                <option value="">Sin archivo digitalizado</option>

                @foreach($digitalizaciones as $digitalizacion)
                    <option value="{{ $digitalizacion->id }}"
                        @selected(old(
                            'digitalizacion_id',
                            $certificado->digitalizacion_id
                        ) == $digitalizacion->id)>

                        {{ $digitalizacion->nombre_original }}
                    </option>
                @endforeach
            </select>

            <div class="cf-help">
                Para asociar un archivo nuevo, cárguelo primero
                en Digitalización documental.
            </div>
        </div>

        <div class="cf-group">
            <label for="acta_ids">Actas relacionadas</label>

            <select id="acta_ids"
                    name="acta_ids[]"
                    multiple
                    size="6"
                    class="cf-control">

                @foreach($actas as $acta)
                    <option
                        value="{{ $acta->id }}"
                        data-nivel="{{ $acta->nivel_id }}"
                        data-estudiantes="{{ $acta->actaEstudiantes
                            ->pluck('estudiante_id')->implode(',') }}"
                        @selected(in_array(
                            (int) $acta->id,
                            $seleccionActas,
                            true
                        ))>

                        {{ $acta->numero_acta ?? 'Acta sin número' }}
                        / {{ $acta->anio }}
                        — {{ $acta->institucionEducativa?->nombre }}
                    </option>
                @endforeach
            </select>

            <div class="cf-help">
                Se muestran las actas correspondientes al estudiante
                y nivel elegidos. Mantenga presionada la tecla Ctrl
                para seleccionar varias.
            </div>
        </div>

        <div class="cf-group">
            <label>Observaciones generales</label>

            <textarea name="observaciones"
                      rows="4"
                      maxlength="10000"
                      class="cf-control">{{ old(
                          'observaciones',
                          $certificado->observaciones
                      ) }}</textarea>
        </div>
    </div>

    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <button type="submit" class="btn btn-primary">
            {{ $editando
                ? 'Guardar cambios'
                : 'Registrar certificado' }}
        </button>

        <a href="{{ route('certificados.index') }}"
           class="btn btn-secondary">
            Cancelar
        </a>
    </div>
</form>

<template id="plantilla-periodo">

    <div class="cf-periodo">

        <div class="cf-group">
            <label>Grado</label>

            <select data-campo="grado_id"
                    class="cf-control grado-periodo">

                <option value="">Seleccione</option>

                @foreach($grados as $grado)
                    <option value="{{ $grado->id }}"
                            data-nivel="{{ $grado->nivel_id }}">
                        {{ $grado->nombre }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="cf-group">
            <label>Año</label>

            <input type="number"
                   data-campo="anio"
                   min="1800"
                   max="{{ now()->year }}"
                   class="cf-control">
        </div>

        <div class="cf-group">
            <label>Observaciones</label>

            <input type="text"
                   data-campo="observaciones"
                   maxlength="1000"
                   class="cf-control">
        </div>

        <div class="cf-group">
            <button type="button"
                    class="btn btn-danger quitar-periodo">
                Quitar
            </button>
        </div>
    </div>
</template>

<script>
    document.addEventListener('DOMContentLoaded', function () {

        const nivel = document.getElementById('nivel_id');
        const estudiante = document.getElementById('estudiante_id');
        const contenedor = document.getElementById('periodos');
        const plantilla = document.getElementById('plantilla-periodo');
        const actas = document.getElementById('acta_ids');

        let indice = Math.max(
            0,
            ...Array.from(
                contenedor.querySelectorAll('select[name]')
            ).map(function (select) {
                const match = select.name.match(/\[(\d+)\]/);
                return match ? Number(match[1]) + 1 : 0;
            })
        );

        function filtrarGrados() {

            contenedor.querySelectorAll('.grado-periodo')
                .forEach(function (select) {

                    Array.from(select.options).forEach(function (opcion) {

                        const visible =
                            !opcion.value ||
                            opcion.dataset.nivel === nivel.value;

                        opcion.hidden = !visible;
                        opcion.disabled = !visible;

                        if (!visible && opcion.selected) {
                            select.value = '';
                        }
                    });
                });
        }

        function filtrarActas() {

            Array.from(actas.options).forEach(function (opcion) {

                const estudiantes =
                    (opcion.dataset.estudiantes || '').split(',');

                const visible =
                    Boolean(estudiante.value) &&
                    Boolean(nivel.value) &&
                    opcion.dataset.nivel === nivel.value &&
                    estudiantes.includes(estudiante.value);

                opcion.hidden = !visible;
                opcion.disabled = !visible;

                if (!visible) {
                    opcion.selected = false;
                }
            });
        }

        document.getElementById('agregar-periodo')
            .addEventListener('click', function () {

                if (contenedor.children.length >= 30) {
                    alert('Se permiten hasta 30 periodos académicos.');
                    return;
                }

                const fragmento = plantilla.content.cloneNode(true);

                fragmento.querySelectorAll('[data-campo]')
                    .forEach(function (campo) {
                        campo.name =
                            `periodos[${indice}][${campo.dataset.campo}]`;
                    });

                indice++;
                contenedor.appendChild(fragmento);
                filtrarGrados();
            });

        contenedor.addEventListener('click', function (evento) {

            if (evento.target.classList.contains('quitar-periodo')) {
                evento.target.closest('.cf-periodo').remove();
            }
        });

        nivel.addEventListener('change', function () {
            filtrarGrados();
            filtrarActas();
        });

        estudiante.addEventListener('change', filtrarActas);

        filtrarGrados();
        filtrarActas();
    });
</script>

@endsection