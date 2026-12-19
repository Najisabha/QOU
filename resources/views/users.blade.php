@extends('management')
@section('heading','بيانات المستخدمين')
@section('description','الحسابات المسجّلة ونشاطها في الامتحانات، باستثناء الزوار.')
@section('page')
<section class="panel stack">
<form class="line finder" action="/admin/users"><input type="search" name="q" value="{{$term}}" placeholder="ابحث بالاسم أو البريد الإلكتروني" aria-label="بحث المستخدمين"><button>بحث</button>@if($term!=='')<a href="/admin/users">مسح</a>@endif</form>
<h3>المستخدمون <small>{{$users->total()}}</small></h3>
@if($users->isEmpty())<p class="muted">{{$term!==''?'لا يوجد حساب مطابق للبحث.':'لا توجد حسابات مسجّلة حتى الآن.'}}</p>
@else<div class="scroll"><table>
<thead><tr><th>الاسم</th><th>البريد الإلكتروني</th><th>تاريخ التسجيل</th><th>المحاولات</th><th>آخر محاولة</th></tr></thead>
<tbody>@foreach($users as $user)<tr><td>{{$user->name}}</td><td><bdi>{{$user->email}}</bdi></td><td>{{substr($user->created_at??'—',0,10)}}</td><td>{{$user->attempt_count}}</td><td>{{substr($user->last_attempt??'—',0,10)}}</td></tr>@endforeach</tbody>
</table></div>@include('pager',['rows'=>$users]) @endif</section>
@endsection