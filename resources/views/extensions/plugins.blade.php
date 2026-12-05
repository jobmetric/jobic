@extends('common.admin')
@section('title'){{ $pluginPageTitle }}@endsection
@section('content')
@php($hasSlideshowPreview = $extension->namespace === \App\Extensions\Module\JobicSlideshow\JobicSlideshow::class)
@php($hasArticlesPreview = $extension->namespace === \App\Extensions\Module\JobicStarterArticles\JobicStarterArticles::class)
@php($hasPreview = $hasSlideshowPreview || $hasArticlesPreview)
@php($previewTitle = __('site.preview'))
<form class="crud-page crud-language-form" data-extension-form method="POST" action="{{ $record ? route('admin.settings.extensions.plugins.update', [$extension->id, $record->id]) : route('admin.settings.extensions.plugins.store', $extension->id) }}" data-new-url="{{ route('admin.settings.extensions.plugins.create', $extension->id) }}">
    @csrf
    @if($version)<input type="hidden" name="_version" value="{{ $version }}">@endif
    <header @class(['crud-toolbar', 'is-sticky', 'crud-plugin-preview-toolbar' => $hasPreview])>
        <div><h1>{{ $pluginPageTitle }}</h1></div>
        @if($hasPreview)
            <div class="crud-plugin-preview-toolbar__actions">
                <button type="button" class="vuero-button" data-slideshow-preview-open>
                    {{ $previewTitle }}
                </button>
                <div data-crud-toolbar></div>
            </div>
        @else
            <div data-crud-toolbar></div>
        @endif
    </header>
    <p class="crud-hint">{{ __('extensions.save_hint') }}</p>
    @cmsHook('jobic.admin.extensions.form.before', ['operation' => 'plugin', 'id' => $record?->id])
    <fieldset class="crud-form-fields">
        <x-form.field variant="crud" :label="__('extensions.name')" for="plugin-name" error="name"><x-form.input id="plugin-name" name="name" :value="$record?->name ?? trans($extension->info['title'] ?? $extension->name)" maxlength="255" required /></x-form.field>
        <x-form.field variant="crud" :label="__('extensions.status')" for="plugin-status" error="status"><x-form.select id="plugin-status" name="status"><option value="1" @selected($record?->status ?? true)>{{ __('extensions.active') }}</option><option value="0" @selected($record && !$record->status)>{{ __('extensions.inactive') }}</option></x-form.select></x-form.field>
    </fieldset>
    @if($hasPreview)
        @include('extensions.slideshow-preview-dialog')
    @endif
    @include('extensions.plugin-settings')
    <div data-settings-errors role="alert"></div>
    @cmsHook('jobic.admin.extensions.form.after', ['operation' => 'plugin', 'id' => $record?->id])
</form>
@include('common.crud.dialog')
<x-history.disclosure>
<section class="crud-history crud-page" data-record-history @if(!$record) hidden @endif>
    <header><h2>{{ __('extensions.history') }}</h2><button type="button" class="vuero-button" data-history-refresh>{{ __('extensions.history_refresh') }}</button></header>
    <p class="crud-hint">{{ __('extensions.history_hint') }}</p>
    <div data-history-entries aria-live="polite"></div>
    <footer><button type="button" class="vuero-button" data-history-previous>{{ __('extensions.previous') }}</button><span data-history-page></span><button type="button" class="vuero-button" data-history-next>{{ __('extensions.next') }}</button></footer>
</section>
</x-history.disclosure>

@endsection
@push('scripts') @vite('resources/js/extensions/form.js', 'vuero/build') @endpush
