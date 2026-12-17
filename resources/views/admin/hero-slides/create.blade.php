@extends('layouts.admin')

@section('title', __('heroslides.add'))

@section('content')
    <div class="container-fluid py-4">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h4 fw-semibold mb-0">@lang('heroslides.add')</h1>
            <a href="{{ route('admin.hero-slides.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left"></i> @lang('heroslides.back')
            </a>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger border-0 shadow-sm rounded-3">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.hero-slides.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @include('admin.hero-slides._form', ['slide' => null])
        </form>

    </div>
@endsection
