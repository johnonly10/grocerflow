@extends('layouts.admin')
@section('title', ($item->exists ? 'Edit ' : 'Add ').Str::singular($type))

@section('content')
    <x-shared.page-header :title="($item->exists ? 'Edit ' : 'Add ').Str::singular($type)" />
    <x-shared.cards.panel class="gf-form-width">
        <form method="POST" enctype="multipart/form-data" action="{{ $item->exists ? route('admin.website.update', [$type, $item->id]) : route('admin.website.store', $type) }}">
            @csrf
            @if ($item->exists)
                @method('PUT')
            @endif
            <x-shared.forms.input name="title" label="Title" :value="$item->title" maxlength="160" required />
            @if ($type === 'banners')
                <x-shared.forms.input name="link_url" label="Link" type="url" :value="$item->link_url" maxlength="255" hint="The page that opens when someone clicks the banner. Optional." />
            @else
                <x-shared.forms.textarea name="description" label="Description" :value="$item->description" maxlength="2000" />
            @endif
            @if ($item->image_path)
                <img class="gf-thumbnail mb-3" src="{{ Storage::disk('public')->url($item->image_path) }}" alt="Current image">
            @endif
            <x-shared.forms.input name="image" :label="$item->image_path ? 'Replace image' : 'Image'" type="file" accept=".jpg,.jpeg,.png,.webp" hint="JPG, PNG or WebP, up to 4 MB." :required="$type === 'banners' && ! $item->exists" />
            <div class="row">
                <div class="col-sm-6"><x-shared.forms.input name="starts_at" label="Show from" type="datetime-local" :value="$item->starts_at?->format('Y-m-d\TH:i')" /></div>
                <div class="col-sm-6"><x-shared.forms.input name="ends_at" label="Show until" type="datetime-local" :value="$item->ends_at?->format('Y-m-d\TH:i')" /></div>
            </div>
            <x-shared.forms.switch name="is_active" label="Show on the website" :checked="$item->is_active" />
            <button class="btn btn-primary">Save</button>
            <a class="btn btn-outline-secondary" href="{{ route('admin.website.index') }}">Cancel</a>
        </form>
    </x-shared.cards.panel>
@endsection
