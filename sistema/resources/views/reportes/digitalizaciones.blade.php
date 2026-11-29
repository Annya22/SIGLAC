@extends('layouts.app')

@section('title', 'Reporte de digitalización documental')

@section('content')

    @include('reportes.partials.detalle', [
        'tipoReporte' => 'digitalizaciones',
    ])

@endsection