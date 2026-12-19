@extends('layout')
@section('content')
<link rel="stylesheet" href="/admin.css?v=plans4">
<div class="desk console">
<aside class="rail">
<div class="identity"><span>م</span><div>مدير المنصة<div>لوحة الإدارة</div></div></div>
<nav aria-label="أقسام الإدارة">
@foreach([['admin','chart','نظرة عامة'],['admin/exams','paper','إدارة الامتحانات'],['admin/colleges','cap','الكليات والخطط'],['admin/create','paper','إضافة امتحان'],['admin/subjects','book','المواد'],['admin/names','calc','أسماء الامتحانات'],['admin/users','user','بيانات المستخدمين']] as [$path,$icon,$label])
<a href="/{{$path}}" @if(request()->is($path)||($path==='admin/exams' && request()->is('admin/exams/*'))||($path==='admin/subjects' && request()->is('admin/subjects/*'))||($path==='admin/colleges' && request()->is('admin/colleges/*','admin/majors/*'))) aria-current="page" @endif><svg><use href="#{{$icon}}"/></svg>{{$label}}</a>
@endforeach
</nav>
<a href="/" class="return">عرض الموقع <svg><use href="#arrow"/></svg></a>
</aside>
<div class="stack pages">
<div class="bar"><div><h1>@yield('heading')</h1><p class="muted">@yield('description')</p></div>@yield('action')</div>
@yield('page')</div></div>
@endsection



