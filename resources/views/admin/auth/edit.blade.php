@extends('admin.layouts.app')
@section('content')
<form class="card p-4" method="post" action="{{ route('admin.login.update', $data->id) }}">
    @csrf
    <h3>{{ __('messages.settings') }}</h3>
    <label class="my-2">{{ __('playzo.user') }}<input class="form-control" name="username" value="{{ old('username',$data->username) }}" required></label>
    @foreach(['current_password'=>'current','password'=>'password','password_confirmation'=>'repeat'] as $key=>$label)
        <label class="my-2">{{ __('playzo.'.$label) }}<input class="form-control" name="{{ $key }}" type="password" required></label>
    @endforeach
    <button class="btn btn-primary mt-3">{{ __('messages.Save') }}</button>
</form>
@endsection
