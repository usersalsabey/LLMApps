@extends('adminlte::page')

@section('title', 'Dashboard')

@section('content_header')
    <h1>Dashboard</h1>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Quick Links</h3>
        </div>
        <div class="card-body">
            <a href="{{ route('chat.index') }}" class="btn btn-primary">Buka AI Chat</a>
        </div>
    </div>
@endsection

@section('js')
    @stack('js')
@endsection