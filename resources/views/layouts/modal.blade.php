{{-- A form fragment loaded into a pop-up (request header X-Modal). --}}
<div data-modal-content data-title="@yield('title')" data-size="@yield('modal-size', 'md')">
    @yield('content')
</div>
