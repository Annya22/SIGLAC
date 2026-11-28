@extends('layouts.app')

@section('title', 'Gestión de solicitudes | SIGLAC')

@section('content')

<style>
    .filters-card {
        margin-bottom: 22px;
    }

    .filters-grid {
        display: grid;
        grid-template-columns: minmax(0, 2fr) minmax(220px, 1fr);
        gap: 14px;
    }

    .filter-group label {
        display: block;
        margin-bottom: 7px;
        font-size: 13px;
        font-weight: 600;
        color: #344054;
    }

    .filter-control {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid #d0d5dd;
        border-radius: 7px;
        background: #ffffff;
        font-size: 14px;
        outline: none;
        box-sizing: border-box;
    }

    .filter-control:focus {
        border-color: #17365d;
    }

    .filter-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 18px;
    }

    .table-container {
        overflow-x: auto;
    }

    .solicitud-code {
        font-weight: 700;
        color: #17365d;
        white-space: nowrap;
    }

    .solicitante-name {
        font-weight: 600;
        color: #101828;
    }

    .secondary-text {
        margin-top: 3px;
        color: #667085;
        font-size: 12px;
    }

    .status-badge {
        display: inline-block;
        padding: 6px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    .status-search {
        background: #eff8ff;
        color: #175cd3;
    }

    .status-observed {
        background: #fffaeb;
        color: #b54708;
    }

    .status-attended {
        background: #ecfdf3;
        color: #027a48;
    }

    .status-not-found {
        background: #fef3f2;
        color: #b42318;
    }

    .results-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 18px;
    }

    .results-header h3 {
        margin: 0;
        color: #101828;
    }

    .results-count {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 14px;
        background: #f2f4f7;
        color: #344054;
        font-size: 12px;
        font-weight: 600;
    }

    .empty-state {
        padding: 35px 20px;
        text-align: center;
        color: #667085;
    }

    .empty-state strong {
        display: block;
        margin-bottom: 6px;
        color: #344054;
    }

    .pagination-container {
        margin-top: 20px;
    }

    .actions-cell {
        white-space: nowrap;
    }

    @media (max-width: 760px) {
        .filters-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="page-header">

    <div>
        <h2>Gestión de solicitudes</h2>

        <p>
            Registre y consulte las solicitudes relacionadas con
            la búsqueda de documentación académica histórica.
        </p>
    </div>

    @if (auth()->user()->hasPermission('solicitudes.crear'))

        <a
            href="{{ route('solicitudes.create') }}"
            class="btn btn-primary"
        >
            Nueva solicitud
        </a>

    @endif

</div>

<div class="card filters-card">

    <form
        method="GET"
        action="{{ route('solicitudes.index') }}"
    >

        <div class="filters-grid">

            <div class="filter-group">

                <label for="buscar">
                    Búsqueda
                </label>

                <input
                    type="text"
                    id="buscar"
                    name="buscar"
                    class="filter-control"
                    value="{{ $buscar }}"
                    placeholder="Código, solicitante, documento, estudiante o institución..."
                    autocomplete="off"
                >

            </div>

            <div class="filter-group">

                <label for="estado">
                    Estado
                </label>

                <select
                    id="estado"
                    name="estado"
                    class="filter-control"
                >
                    <option value="">
                        Todos los estados
                    </option>

                    <option
                        value="en_busqueda"
                        @selected($estado === 'en_busqueda')
                    >
                        En búsqueda
                    </option>

                    <option
                        value="observada"
                        @selected($estado === 'observada')
                    >
                        Observada
                    </option>

                    <option
                        value="atendida"
                        @selected($estado === 'atendida')
                    >
                        Atendida
                    </option>

                    <option
                        value="no_localizada"
                        @selected($estado === 'no_localizada')
                    >
                        No localizada
                    </option>

                </select>

            </div>

        </div>

        <div class="filter-actions">

            <button
                type="submit"
                class="btn btn-primary"
            >
                Buscar
            </button>

            @if ($buscar !== '' || $estado !== '')

                <a
                    href="{{ route('solicitudes.index') }}"
                    class="btn btn-secondary"
                >
                    Limpiar filtros
                </a>

            @endif

        </div>

    </form>

</div>

<div class="card">

    <div class="results-header">

        <h3>
            Solicitudes registradas
        </h3>

        <span class="results-count">
            {{ $solicitudes->total() }}
            {{ $solicitudes->total() === 1 ? 'solicitud' : 'solicitudes' }}
        </span>

    </div>

    <div class="table-container">

        <table>

            <thead>

                <tr>
                    <th>Código</th>
                    <th>Fecha</th>
                    <th>Solicitante</th>
                    <th>Estudiante declarado</th>
                    <th>Periodo</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>

            </thead>

            <tbody>

                @forelse ($solicitudes as $solicitud)

                    @php
                        $estadoClase = match ($solicitud->estado) {
                            'en_busqueda' => 'status-search',
                            'observada' => 'status-observed',
                            'atendida' => 'status-attended',
                            'no_localizada' => 'status-not-found',
                            default => '',
                        };

                        $estadoTexto = match ($solicitud->estado) {
                            'en_busqueda' => 'En búsqueda',
                            'observada' => 'Observada',
                            'atendida' => 'Atendida',
                            'no_localizada' => 'No localizada',
                            default => ucfirst($solicitud->estado),
                        };

                        $anioInicio = $solicitud->anio_inicio_declarado;
                        $anioFin = $solicitud->anio_fin_declarado;

                        if ($anioInicio && $anioFin) {
                            $periodo = $anioInicio === $anioFin
                                ? (string) $anioInicio
                                : "{$anioInicio} - {$anioFin}";
                        } elseif ($anioInicio) {
                            $periodo = "Desde {$anioInicio}";
                        } elseif ($anioFin) {
                            $periodo = "Hasta {$anioFin}";
                        } else {
                            $periodo = 'No precisado';
                        }
                    @endphp

                    <tr>

                        <td>
                            <span class="solicitud-code">
                                {{ $solicitud->codigo }}
                            </span>
                        </td>

                        <td>
                            {{ $solicitud->fecha_ingreso?->format('d/m/Y') ?? '—' }}

                            <div class="secondary-text">
                                {{ $solicitud->fecha_ingreso?->format('H:i') ?? '' }}
                            </div>
                        </td>

                        <td>

                            <div class="solicitante-name">
                                {{ $solicitud->nombres_solicitante }}

                                @if ($solicitud->apellidos_solicitante)
                                    {{ $solicitud->apellidos_solicitante }}
                                @endif
                            </div>

                            @if ($solicitud->numero_documento)

                                <div class="secondary-text">
                                    {{ $solicitud->tipo_documento ?: 'Documento' }}:
                                    {{ $solicitud->numero_documento }}
                                </div>

                            @endif

                        </td>

                        <td>

                            {{ $solicitud->nombres_estudiante_declarados ?: 'No precisado' }}

                            @if ($solicitud->institucion_declarada)

                                <div class="secondary-text">
                                    {{ $solicitud->institucion_declarada }}
                                </div>

                            @endif

                        </td>

                        <td>
                            {{ $periodo }}
                        </td>

                        <td>

                            <span class="status-badge {{ $estadoClase }}">
                                {{ $estadoTexto }}
                            </span>

                        </td>

                        <td class="actions-cell">

                            <a
                                href="{{ route('solicitudes.show', $solicitud) }}"
                                class="btn btn-secondary"
                            >
                                Ver
                            </a>

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="7">

                            <div class="empty-state">

                                <strong>
                                    No se encontraron solicitudes.
                                </strong>

                                @if ($buscar !== '' || $estado !== '')

                                    Revise los criterios de búsqueda
                                    e intente nuevamente.

                                @else

                                    Todavía no existen solicitudes
                                    registradas en SIGLAC.

                                @endif

                            </div>

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    @if ($solicitudes->hasPages())

        <div class="pagination-container">
            {{ $solicitudes->links() }}
        </div>

    @endif

</div>

@endsection