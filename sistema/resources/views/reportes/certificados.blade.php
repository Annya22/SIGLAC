@extends('layouts.app')

@section('title', 'Reporte de certificados históricos')

@section('content')

    @include('reportes.partials.detalle', [
        'tipoReporte' => 'certificados',
    ])

@endsection