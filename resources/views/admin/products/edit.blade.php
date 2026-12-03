@extends('layouts.app')

@section('content')
<div class="admin-page">
    <section class="admin-panel admin-form-panel product-form-panel">
        <h1>CẬP NHẬT MÓN ĂN</h1>
        @include('admin.products._form')
    </section>
</div>
@endsection
