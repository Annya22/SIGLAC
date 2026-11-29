@extends('layouts.app')

@section('title', 'Reporte de tiempos de atención')

@section('content')

    @include('reportes.partials.detalle', [
        'tipoReporte' => 'tiempos',
    ])

@endsection