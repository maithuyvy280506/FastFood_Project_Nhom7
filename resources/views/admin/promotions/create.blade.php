@extends('layouts.app')

@section('content')
<div class="admin-page">
    <section class="admin-panel admin-form-panel">
        <h1>THÊM MÃ KHUYẾN MÃI</h1>
        @include('admin.promotions._form')
    </section>
</div>
@endsection
