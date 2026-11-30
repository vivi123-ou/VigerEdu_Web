@extends('layouts.category')

{{-- Nội dung quản trị ở Admin > Chương trình học (App\Support\ProgramsPage) --}}
@php
  $hero = \App\Support\ProgramsPage::hero('main');
  $cta = \App\Support\ProgramsPage::all();
@endphp

@section('title', $hero['page_title'])
@section('banner_image', $hero['image'])
@section('banner_color', 'rgba(18, 38, 63, 0.8)')
@section('banner_pretitle', $hero['pretitle'])
@section('banner_heading', $hero['heading'])
@section('banner_desc', $hero['description'])

@section('after_content')
  @include('partials.cta-section')
@endsection
