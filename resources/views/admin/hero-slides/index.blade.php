@extends('layouts.admin')

@section('title', __('heroslides.title'))

@section('content')
    <div class="container-fluid py-4">

        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
            <div>
                <h1 class="h4 fw-bold mb-1 text-dark">
                    <i class="bi bi-images me-2" style="color:#2E3192;"></i>@lang('heroslides.title')
                </h1>
                <p class="text-muted small mb-0">@lang('heroslides.subtitle')</p>
            </div>

            <div class="d-flex gap-2">
                <a href="{{ url('/') }}" target="_blank" rel="noopener" class="btn btn-outline-secondary px-3">
                    <i class="bi bi-box-arrow-up-right me-1"></i>@lang('heroslides.view_site')
                </a>
                <a href="{{ route('admin.hero-slides.create') }}" class="btn text-white px-4"
                    style="background-color:#2E3192;">
                    <i class="bi bi-plus-lg me-1"></i>@lang('heroslides.add')
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger border-0 shadow-sm rounded-3">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-0">
                @if ($slides->isEmpty())
                    <div class="text-center text-muted py-5 px-3">
                        <i class="bi bi-images fs-1 d-block mb-2"></i>
                        @lang('heroslides.empty')
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:70px;">@lang('heroslides.col_order')</th>
                                    <th>@lang('heroslides.col_image')</th>
                                    <th>@lang('heroslides.col_link')</th>
                                    <th>@lang('heroslides.col_status')</th>
                                    <th class="text-end" style="min-width:260px;">@lang('heroslides.col_actions')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($slides as $slide)
                                    <tr>
                                        <td class="fw-semibold">{{ $loop->iteration }}</td>

                                        <td>
                                            <img src="{{ asset($slide->image_desktop_ar) }}"
                                                alt="{{ $slide->altText('ar') }}" class="rounded border"
                                                style="width:200px; max-width:100%; height:auto; {{ $slide->is_active ? '' : 'opacity:.45;' }}">
                                        </td>

                                        <td class="small" dir="ltr">
                                            @if ($slide->link)
                                                <span class="text-break">{{ $slide->link }}</span>
                                            @else
                                                <span class="text-muted">@lang('heroslides.no_link')</span>
                                            @endif
                                        </td>

                                        <td>
                                            @if ($slide->is_active)
                                                <span class="badge bg-success-subtle text-success">@lang('heroslides.visible')</span>
                                            @else
                                                <span class="badge bg-secondary-subtle text-secondary">@lang('heroslides.hidden')</span>
                                            @endif
                                        </td>

                                        <td class="text-end">
                                            <div class="d-inline-flex flex-wrap gap-1 justify-content-end">

                                                {{-- Move up --}}
                                                <form action="{{ route('admin.hero-slides.move', $slide) }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="direction" value="up">
                                                    <button type="submit" class="btn btn-sm btn-outline-secondary"
                                                        title="@lang('heroslides.move_up')" @disabled($loop->first)>
                                                        <i class="bi bi-arrow-up"></i>
                                                    </button>
                                                </form>

                                                {{-- Move down --}}
                                                <form action="{{ route('admin.hero-slides.move', $slide) }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="direction" value="down">
                                                    <button type="submit" class="btn btn-sm btn-outline-secondary"
                                                        title="@lang('heroslides.move_down')" @disabled($loop->last)>
                                                        <i class="bi bi-arrow-down"></i>
                                                    </button>
                                                </form>

                                                {{-- Show / hide --}}
                                                <form action="{{ route('admin.hero-slides.toggle', $slide) }}" method="POST">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="btn btn-sm btn-outline-secondary"
                                                        title="{{ $slide->is_active ? __('heroslides.hide') : __('heroslides.show') }}">
                                                        <i class="bi {{ $slide->is_active ? 'bi-eye-slash' : 'bi-eye' }}"></i>
                                                    </button>
                                                </form>

                                                {{-- Edit --}}
                                                <a href="{{ route('admin.hero-slides.edit', $slide) }}"
                                                    class="btn btn-sm text-white" style="background-color:#2E3192;"
                                                    title="@lang('heroslides.edit')">
                                                    <i class="bi bi-pencil"></i>
                                                </a>

                                                {{-- Delete --}}
                                                <form action="{{ route('admin.hero-slides.destroy', $slide) }}" method="POST"
                                                    onsubmit="return confirm('{{ __('heroslides.confirm_delete') }}');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger"
                                                        title="@lang('heroslides.delete')">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

    </div>
@endsection
