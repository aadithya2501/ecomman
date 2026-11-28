@extends('layouts.app')

@section('title', __('Staff'))
@section('fill', '1')

@section('content')
    <x-table-toolbar :title="__('Staff')" :subtitle="__('People who can sign in to this shop, and what they can do.')"
                     :add-url="route('staff.create')" :add-label="__('Add staff')" add-size="lg" :search-placeholder="__('Search by name or email')">
        <x-table-filter name="status" :aria-label="__('Show')" :options="['' => __('Current staff'), 'removed' => __('Removed')]" />
    </x-table-toolbar>
    <x-data-table :source="route('staff.index')" :columns="$columns" :page="$page" :empty="__('Nobody here.')" />
@endsection
