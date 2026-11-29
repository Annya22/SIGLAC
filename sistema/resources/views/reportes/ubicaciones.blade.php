@extends('layouts.app')

@section('title', 'Reporte de ubicación física documental')

@section('content')

    @include('reportes.partials.detalle', [
        'tipoReporte' => 'ubicaciones',
    ])

@endsection