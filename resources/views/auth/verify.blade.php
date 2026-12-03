@extends('layouts.user')

@section('title', '验证邮箱')
@section('breadcrumb')
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ wzRoute('user:home') }}">首页</a></li>
        <li class="breadcrumb-item active">验证邮箱</li>
    </ol>
@endsection
@section('user-content')
    <div class="card card-white">
        <div class="card-body">
            @if (session('resent'))
                <div class="alert alert-success" role="alert">新的验证链接已发送到您的邮箱，请查收。</div>
            @endif
            <p>请点击您邮箱中收到的验证链接，完成邮箱验证。</p>
            <p>如果未收到邮件，请检查垃圾邮件箱，或联系管理员重新发送。</p>
        </div>
    </div>
@endsection
