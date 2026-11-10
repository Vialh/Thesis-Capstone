@extends('admin.accounts.layout')

@section('title', 'Add Account')
@section('heading', auth()->user()->isSuperAdmin() ? 'Add Account' : 'Add Employee Account')

@section('content')
<div class="panel">
    @include('admin.accounts.create-form')
</div>
@endsection
