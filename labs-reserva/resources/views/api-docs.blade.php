@extends('layouts.app')

@section('title', 'Documentação da API - LabsReserva')

@push('styles')
    <link rel="stylesheet" href="{{ asset('swagger/swagger-ui.css') }}">
@endpush

@section('content')
    <div id="swagger-ui"></div>
    <script src="{{ asset('swagger/swagger-ui-bundle.js') }}"></script>
    <script data-documento="{{ route('api.docs', [], false) }}">
        SwaggerUIBundle({
            url: document.currentScript.dataset.documento,
            dom_id: '#swagger-ui',
            validatorUrl: null,
            persistAuthorization: false
        });
    </script>
@endsection
