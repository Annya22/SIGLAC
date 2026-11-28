@extends('layouts.app')

@section('title', 'Nueva solicitud | SIGLAC')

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
        margin: 0 0 5px 0;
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

    .form-grid-three {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 18px;
    }

    .form-group {
        margin-bottom: 18px;
    }

    .form-group:last-child {
        margin-bottom: 0;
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
        padding: 10px 12px;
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

    textarea.form-control {
        resize: vertical;
        min-height: 100px;
    }

    .required {
        color: #b42318;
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
        line-height: 1.4;
    }

    .info-box {
        padding: 13px 15px;
        border: 1px solid #b2ddff;
        border-radius: 7px;
        background: #eff8ff;
        color: #175cd3;
        font-size: 13px;
        line-height: 1.5;
        margin-bottom: 20px;
    }

    .form-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 22px;
    }

    @media (max-width: 800px) {
        .form-grid,
        .form-grid-three {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="page-header">

    <div>
        <h2>Nueva solicitud</h2>

        <p>
            Registre los datos proporcionados por el solicitante
            para iniciar la búsqueda de documentación histórica.
        </p>
    </div>

</div>

<div class="card form-card">

    <form
        method="POST"
        action="{{ route('solicitudes.store') }}"
    >
        @csrf

        {{-- DATOS DEL SOLICITANTE --}}
        <div class="section-box">

            <h3 class="section-title">
                1. Datos del solicitante
            </h3>

            <p class="section-description">
                Registre la información de la persona que presenta
                la solicitud. El solicitante puede ser diferente
                del estudiante cuya documentación se busca.
            </p>

            <div class="form-grid">

                <div class="form-group">

                    <label for="nombres_solicitante">
                        Nombres
                        <span class="required">*</span>
                    </label>

                    <input
                        type="text"
                        id="nombres_solicitante"
                        name="nombres_solicitante"
                        class="form-control"
                        value="{{ old('nombres_solicitante') }}"
                        maxlength="150"
                        required
                    >

                    @error('nombres_solicitante')
                        <div class="error-text">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

                <div class="form-group">

                    <label for="apellidos_solicitante">
                        Apellidos
                    </label>

                    <input
                        type="text"
                        id="apellidos_solicitante"
                        name="apellidos_solicitante"
                        class="form-control"
                        value="{{ old('apellidos_solicitante') }}"
                        maxlength="150"
                    >

                    @error('apellidos_solicitante')
                        <div class="error-text">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

            </div>

            <div class="form-grid">

                <div class="form-group">

                    <label for="tipo_documento">
                        Tipo de documento
                    </label>

                    <select
                        id="tipo_documento"
                        name="tipo_documento"
                        class="form-control"
                    >
                        <option value="">
                            No especificado
                        </option>

                        <option
                            value="DNI"
                            @selected(old('tipo_documento') === 'DNI')
                        >
                            DNI
                        </option>

                        <option
                            value="CE"
                            @selected(old('tipo_documento') === 'CE')
                        >
                            Carné de extranjería
                        </option>

                        <option
                            value="Pasaporte"
                            @selected(old('tipo_documento') === 'Pasaporte')
                        >
                            Pasaporte
                        </option>

                        <option
                            value="Otro"
                            @selected(old('tipo_documento') === 'Otro')
                        >
                            Otro
                        </option>

                    </select>

                    @error('tipo_documento')
                        <div class="error-text">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

                <div class="form-group">

                    <label for="numero_documento">
                        Número de documento
                    </label>

                    <input
                        type="text"
                        id="numero_documento"
                        name="numero_documento"
                        class="form-control"
                        value="{{ old('numero_documento') }}"
                        maxlength="30"
                    >

                    @error('numero_documento')
                        <div class="error-text">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

            </div>

            <div class="form-grid">

                <div class="form-group">

                    <label for="celular">
                        Celular
                    </label>

                    <input
                        type="text"
                        id="celular"
                        name="celular"
                        class="form-control"
                        value="{{ old('celular') }}"
                        maxlength="30"
                    >

                    @error('celular')
                        <div class="error-text">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

                <div class="form-group">

                    <label for="correo">
                        Correo electrónico
                    </label>

                    <input
                        type="email"
                        id="correo"
                        name="correo"
                        class="form-control"
                        value="{{ old('correo') }}"
                        maxlength="254"
                    >

                    @error('correo')
                        <div class="error-text">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

            </div>

        </div>

        {{-- DATOS DECLARADOS --}}
        <div class="section-box">

            <h3 class="section-title">
                2. Información declarada para la búsqueda
            </h3>

            <p class="section-description">
                Registre la información tal como fue proporcionada
                por el solicitante, aunque todavía no haya sido
                verificada dentro de SIGLAC.
            </p>

            <div class="info-box">
                Estos datos no serán reemplazados automáticamente
                por los registros identificados posteriormente.
                Así se conserva lo que originalmente declaró la persona.
            </div>

            <div class="form-group">

                <label for="nombres_estudiante_declarados">
                    Nombre del estudiante declarado
                </label>

                <input
                    type="text"
                    id="nombres_estudiante_declarados"
                    name="nombres_estudiante_declarados"
                    class="form-control"
                    value="{{ old('nombres_estudiante_declarados') }}"
                    maxlength="250"
                    placeholder="Ejemplo: María Pérez García"
                >

                @error('nombres_estudiante_declarados')
                    <div class="error-text">
                        {{ $message }}
                    </div>
                @enderror

            </div>

            <div class="form-grid">

                <div class="form-group">

                    <label for="institucion_declarada">
                        Institución educativa declarada
                    </label>

                    <input
                        type="text"
                        id="institucion_declarada"
                        name="institucion_declarada"
                        class="form-control"
                        value="{{ old('institucion_declarada') }}"
                        maxlength="200"
                        placeholder="Nombre que recuerda el solicitante"
                    >

                    @error('institucion_declarada')
                        <div class="error-text">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

                <div class="form-group">

                    <label for="nivel_declarado">
                        Nivel declarado
                    </label>

                    <input
                        type="text"
                        id="nivel_declarado"
                        name="nivel_declarado"
                        class="form-control"
                        value="{{ old('nivel_declarado') }}"
                        maxlength="50"
                        placeholder="Ejemplo: Secundaria"
                    >

                    @error('nivel_declarado')
                        <div class="error-text">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

            </div>

            <div class="form-grid-three">

                <div class="form-group">

                    <label for="anio_inicio_declarado">
                        Año inicial declarado
                    </label>

                    <input
                        type="number"
                        id="anio_inicio_declarado"
                        name="anio_inicio_declarado"
                        class="form-control"
                        value="{{ old('anio_inicio_declarado') }}"
                        min="1"
                        max="9999"
                        placeholder="Ejemplo: 1988"
                    >

                    @error('anio_inicio_declarado')
                        <div class="error-text">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

                <div class="form-group">

                    <label for="anio_fin_declarado">
                        Año final declarado
                    </label>

                    <input
                        type="number"
                        id="anio_fin_declarado"
                        name="anio_fin_declarado"
                        class="form-control"
                        value="{{ old('anio_fin_declarado') }}"
                        min="1"
                        max="9999"
                        placeholder="Ejemplo: 1990"
                    >

                    @error('anio_fin_declarado')
                        <div class="error-text">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

                <div class="form-group">

                    <label for="declara_desaprobado">
                        ¿Declara cursos desaprobados?
                        <span class="required">*</span>
                    </label>

                    <select
                        id="declara_desaprobado"
                        name="declara_desaprobado"
                        class="form-control"
                        required
                    >

                        <option
                            value="no_precisa"
                            @selected(old(
                                'declara_desaprobado',
                                'no_precisa'
                            ) === 'no_precisa')
                        >
                            No precisa
                        </option>

                        <option
                            value="si"
                            @selected(old('declara_desaprobado') === 'si')
                        >
                            Sí
                        </option>

                        <option
                            value="no"
                            @selected(old('declara_desaprobado') === 'no')
                        >
                            No
                        </option>

                    </select>

                    @error('declara_desaprobado')
                        <div class="error-text">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

            </div>

        </div>

        {{-- DATOS IDENTIFICADOS --}}
        <div class="section-box">

            <h3 class="section-title">
                3. Registros identificados en SIGLAC
            </h3>

            <p class="section-description">
                Esta sección es opcional. Solo seleccione registros
                cuando ya exista evidencia suficiente para identificar
                al estudiante, institución o nivel.
            </p>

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
                                (string) old('estudiante_id') ===
                                (string) $estudiante->id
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
                        </option>

                    @endforeach

                </select>

                <div class="help-text">
                    Déjelo vacío si todavía se está investigando
                    qué estudiante corresponde a la solicitud.
                </div>

                @error('estudiante_id')
                    <div class="error-text">
                        {{ $message }}
                    </div>
                @enderror

            </div>

            <div class="form-grid">

                <div class="form-group">

                    <label for="institucion_educativa_id">
                        Institución identificada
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
                                        'institucion_educativa_id'
                                    ) ===
                                    (string) $institucion->id
                                )
                            >
                                {{ $institucion->nombre }}
                            </option>

                        @endforeach

                    </select>

                    @error('institucion_educativa_id')
                        <div class="error-text">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

                <div class="form-group">

                    <label for="nivel_id">
                        Nivel identificado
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
                                    (string) old('nivel_id') ===
                                    (string) $nivel->id
                                )
                            >
                                {{ $nivel->nombre }}
                            </option>

                        @endforeach

                    </select>

                    @error('nivel_id')
                        <div class="error-text">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

            </div>

        </div>

        {{-- OBSERVACIONES --}}
        <div class="section-box">

            <h3 class="section-title">
                4. Observaciones iniciales
            </h3>

            <p class="section-description">
                Registre información adicional que pueda ayudar
                durante la búsqueda documental.
            </p>

            <div class="form-group">

                <label for="observaciones">
                    Observaciones
                </label>

                <textarea
                    id="observaciones"
                    name="observaciones"
                    class="form-control"
                    placeholder="Ejemplo: El solicitante no recuerda el año exacto de culminación..."
                >{{ old('observaciones') }}</textarea>

                @error('observaciones')
                    <div class="error-text">
                        {{ $message }}
                    </div>
                @enderror

            </div>

        </div>

        <div class="form-actions">

            <button
                type="submit"
                class="btn btn-primary"
            >
                Registrar solicitud
            </button>

            <a
                href="{{ route('solicitudes.index') }}"
                class="btn btn-secondary"
            >
                Cancelar
            </a>

        </div>

    </form>

</div>

@endsection