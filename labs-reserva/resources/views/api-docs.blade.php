@extends('layouts.app')

@section('title', 'Documentação da API - LabsReserva')

@push('styles')
    <link rel="stylesheet" href="{{ route('api-docs.ativos', ['arquivo' => 'swagger-ui.css'], false) }}">
@endpush

@section('content')
    <div id="swagger-ui"></div>
    <script src="{{ route('api-docs.ativos', ['arquivo' => 'swagger-ui-bundle.js'], false) }}"></script>
    <script data-documento="{{ route('api.docs', [], false) }}">
        SwaggerUIBundle({
            url: document.currentScript.dataset.documento,
            dom_id: '#swagger-ui',
            validatorUrl: null,
            persistAuthorization: false
        });
    </script>
@endsection
