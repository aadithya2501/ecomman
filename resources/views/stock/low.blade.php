@extends('layouts.app')

@section('title', __('Low stock'))
@section('fill', '1')

@section('content')
    <x-table-toolbar :title="__('Low stock')" :subtitle="__('Items at or below their reorder level. The furthest below are at the top.')" :search-placeholder="__('Search low stock')" />
    <x-data-table :source="route('stock.low')" :columns="$columns" :page="$page" :order="[]"
                  :empty="__('Nothing is running low. Set a reorder level on items to see them here when they run low.')" />
@endsection
