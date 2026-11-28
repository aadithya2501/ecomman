@extends('layouts.app')

@section('title', __('Shops'))
@section('fill', '1')

@section('content')
    <x-table-toolbar :title="__('Shops')" :subtitle="__('Every shop on the platform.')" :add-url="route('platform.businesses.create')"
                     :add-label="__('Add a shop')" add-size="drawer" :search-placeholder="__('Search shops')">
        <x-table-filter name="status" :aria-label="__('Show')" :options="['' => __('Active shops'), 'deleted' => __('Deleted shops')]" />
    </x-table-toolbar>
    <x-data-table :source="route('platform.businesses.index')" :columns="$columns" :page="$page" :order="[[3, 'desc']]" :empty="__('No shops yet. Add the first one.')" />
@endsection
