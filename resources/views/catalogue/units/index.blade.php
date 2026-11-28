@extends('layouts.app')

@section('title', __('Units'))
@section('fill', '1')

@section('content')
    <x-table-toolbar :title="__('Units')" :subtitle="__('How you count and sell items.')" :add-url="route('units.create')" :add-label="__('Add unit')" :search-placeholder="__('Search units')">
        <x-table-filter name="status" :aria-label="__('Show')" :options="['' => __('Active'), 'deleted' => __('Deleted')]" />
        <x-button :href="route('items.index')" variant="secondary" data-page-only>{{ __('Items') }}</x-button>
    </x-table-toolbar>
    <x-data-table :source="route('units.index')" :columns="$columns" :page="$page" :empty="__('No units here.')" />
@endsection
