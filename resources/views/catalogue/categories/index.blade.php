@extends('layouts.app')

@section('title', __('Categories'))
@section('fill', '1')

@section('content')
    <x-table-toolbar :title="__('Categories')" :subtitle="__('Group items to find them faster.')" :add-url="route('categories.create')" :add-label="__('Add category')" :search-placeholder="__('Search categories')">
        <x-table-filter name="status" :aria-label="__('Show')" :options="['' => __('Active'), 'deleted' => __('Deleted')]" />
        <x-button :href="route('items.index')" variant="secondary" data-page-only>{{ __('Items') }}</x-button>
    </x-table-toolbar>
    <x-data-table :source="route('categories.index')" :columns="$columns" :page="$page" :empty="__('No categories here.')" />
@endsection
