@extends('layouts.app')

@section('title', 'Reporte de solicitudes')

@section('content')

    @include('reportes.partials.detalle', [
        'tipoReporte' => 'solicitudes',
    ])

@endsection