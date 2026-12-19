@extends('layout')
@section('content')
@include('path')
<div class="bar"><h1 class="catalog-title">{{$major->name}}</h1>
@if(session('admin'))<a href="/admin/majors/{{$major->id}}/plan">إدارة مواد الخطة ←</a>@endif</div>
<section class="catalog">
<div class="bar"><h2>أقسام الخطة الدراسية</h2></div>
<div class="grid">
@foreach($available as $key=>$label)
<a class="panel entry" href="/majors/{{$major->id}}/sections/{{$key}}">
<div class="line"><b class="icon c{{$loop->index%6}}"><svg><use href="#{{['cap','globe','book','paper','chart','pc'][$loop->index%6]}}"/></svg></b><h3>{{$label}}</h3></div>
<div class="meta">عدد المواد · {{$counts[$key]??0}}</div>
<div class="start">عرض المواد <svg><use href="#arrow"/></svg></div></a>
@endforeach</div></section>
@endsection

