@include('layouts.header')
<div class="container mt-5" style="min-height:600px;">
    <h1 class="text-center" style="font-size:8rem">@yield('code')</h1>
    <h1 class="text-center" style="font-size:3rem">@yield('message')</h1>
</div>
@include('layouts.footer')