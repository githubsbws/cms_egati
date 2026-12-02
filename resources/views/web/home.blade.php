@extends('web.layouts.mainlayout')

@section('body_class', 'home-video')

@section('content')
@include('web.home.content')
@include('web.partials.event-banner')
@endsection