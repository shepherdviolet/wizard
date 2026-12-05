@extends('layouts.admin')

@section('title', '创建用户')
@section('breadcrumb')
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ wzRoute('user:home') }}">@lang('common.home')</a></li>
        <li class="breadcrumb-item">系统管理</li>
        <li class="breadcrumb-item"><a href="{{ wzRoute('admin:users') }}">用户管理</a></li>
        <li class="breadcrumb-item active">创建用户</li>
    </ol>
@endsection
@section('admin-content')
    <div class="card card-white">
        <div class="card-header">创建用户</div>
        <div class="card-body">
            <form method="post" action="{{ wzRoute('admin:users:create:handle') }}"
                  data-password-encrypt="{{ wzRoute('password:public-key') }}" style="max-width: 300px;">
                {{ csrf_field() }}

                <div class="form-group">
                    <label for="create-username" class="bmd-label-floating">@lang('common.username')</label>
                    <input id="create-username" type="text" class="form-control" name="name" value="{{ old('name') }}" required autofocus>

                    @if ($errors->has('name'))
                        <div class="invalid-feedback d-block">
                            {{ $errors->first('name') }}
                        </div>
                    @endif
                </div>

                <div class="form-group">
                    <label for="create-email" class="bmd-label-floating">@lang('common.email')</label>
                    <input id="create-email" type="email" class="form-control" name="email" value="{{ old('email') }}" required>

                    @if ($errors->has('email'))
                        <div class="invalid-feedback d-block">
                            {{ $errors->first('email') }}
                        </div>
                    @endif
                </div>

                <div class="form-group">
                    <label for="create-password" class="bmd-label-floating">@lang('common.password')</label>
                    <input id="create-password" type="password" class="form-control" name="password" required>

                    @if ($errors->has('password'))
                        <div class="invalid-feedback d-block">
                            {{ $errors->first('password') }}
                        </div>
                    @endif
                </div>

                <div class="form-group">
                    <label for="create-password-confirm" class="bmd-label-floating">@lang('common.password_confirm')</label>
                    <input id="create-password-confirm" type="password" class="form-control" name="password_confirmation" required>
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-success btn-raised">创建用户</button>
                    <a class="btn btn-default" href="{{ wzRoute('admin:users') }}">返回</a>
                </div>
            </form>
        </div>
    </div>
@endsection
