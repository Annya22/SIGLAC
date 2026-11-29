@extends('layouts.app')

@section('title', 'Reporte de actas históricas')

@section('content')

    @include('reportes.partials.detalle', [
        'tipoReporte' => 'actas',
    ])

@endsection