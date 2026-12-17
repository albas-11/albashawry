@php
    $isEdit = $slide !== null;

    // [field name, is required when creating]
    $imageFields = [
        ['image_desktop_ar', true],
        ['image_mobile_ar', true],
        ['image_desktop_en', false],
        ['image_mobile_en', false],
    ];
@endphp

<div class="card shadow-sm border-0 rounded-4 mb-4">
    <div class="card-body p-4">
        <h2 class="h6 fw-bold mb-1">@lang('heroslides.section_images')</h2>
        <p class="text-muted small mb-1">@lang('heroslides.images_hint')</p>
        <p class="text-muted small mb-4">@lang('heroslides.english_hint')</p>

        <div class="row g-4">
            @foreach ($imageFields as [$name, $requiredOnCreate])
                @php
                    $isEnglish = str_ends_with($name, '_en');
                    $current = $isEdit ? $slide->{$name} : null;
                @endphp

                <div class="col-md-6">
                    <label for="{{ $name }}" class="form-label fw-semibold">
                        @lang('heroslides.field_' . $name)
                        @if ($requiredOnCreate && ! $isEdit)
                            <span class="text-danger">*</span>
                        @elseif ($isEnglish)
                            <span class="text-muted fw-normal small">({{ __('heroslides.optional') }})</span>
                        @endif
                    </label>

                    @if ($current)
                        <div class="mb-2">
                            <div class="text-muted small mb-1">@lang('heroslides.current_image')</div>
                            <img src="{{ asset($current) }}" alt="" class="rounded border"
                                style="max-width:100%; max-height:140px; height:auto;">
                        </div>
                    @endif

                    <input type="file" id="{{ $name }}" name="{{ $name }}"
                        class="form-control @error($name) is-invalid @enderror"
                        accept="image/jpeg,image/png,image/webp"
                        @if ($requiredOnCreate && ! $isEdit) required @endif>

                    @error($name)
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror

                    @if ($isEdit && $current)
                        <div class="form-text">@lang('heroslides.replace_hint')</div>
                    @endif

                    @if ($isEnglish && $current)
                        <div class="form-check mt-2">
                            <input type="checkbox" class="form-check-input" id="remove_{{ $name }}"
                                name="remove_{{ $name }}" value="1">
                            <label class="form-check-label small" for="remove_{{ $name }}">
                                @lang('heroslides.remove_image')
                            </label>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-4 mb-4">
    <div class="card-body p-4">
        <h2 class="h6 fw-bold mb-3">@lang('heroslides.section_details')</h2>

        <div class="mb-3">
            <label for="link" class="form-label fw-semibold">@lang('heroslides.field_link')</label>
            <input type="text" id="link" name="link" dir="ltr"
                class="form-control @error('link') is-invalid @enderror"
                value="{{ old('link', $isEdit ? $slide->link : '') }}" placeholder="/products/sunglasses">
            @error('link')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
            <div class="form-text">@lang('heroslides.link_hint')</div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label for="alt_ar" class="form-label fw-semibold">@lang('heroslides.field_alt_ar')</label>
                <input type="text" id="alt_ar" name="alt_ar" maxlength="255" dir="rtl"
                    class="form-control @error('alt_ar') is-invalid @enderror"
                    value="{{ old('alt_ar', $isEdit ? $slide->alt_ar : '') }}">
                @error('alt_ar')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-md-6">
                <label for="alt_en" class="form-label fw-semibold">@lang('heroslides.field_alt_en')</label>
                <input type="text" id="alt_en" name="alt_en" maxlength="255" dir="ltr"
                    class="form-control @error('alt_en') is-invalid @enderror"
                    value="{{ old('alt_en', $isEdit ? $slide->alt_en : '') }}">
                @error('alt_en')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-12">
                <div class="form-text mt-0">@lang('heroslides.alt_hint')</div>
            </div>
        </div>

        {{-- The hidden input makes an unchecked box send 0 --}}
        <input type="hidden" name="is_active" value="0">
        <div class="form-check form-switch">
            <input type="checkbox" class="form-check-input" id="is_active" name="is_active" value="1"
                @checked(old('is_active', $isEdit ? $slide->is_active : true))>
            <label class="form-check-label" for="is_active">@lang('heroslides.active')</label>
        </div>
    </div>
</div>

<div class="d-flex gap-2">
    <button type="submit" class="btn text-white px-4" style="background-color:#2E3192;">
        <i class="bi bi-check-lg me-1"></i>@lang('heroslides.save')
    </button>
    <a href="{{ route('admin.hero-slides.index') }}" class="btn btn-outline-secondary">@lang('heroslides.cancel')</a>
</div>
