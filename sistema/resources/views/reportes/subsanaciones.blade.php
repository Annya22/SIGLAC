@extends('layouts.app')

@section('title', 'Reporte de subsanaciones académicas')

@section('content')

    @include('reportes.partials.detalle', [
        'tipoReporte' => 'subsanaciones',
    ])

@endsection