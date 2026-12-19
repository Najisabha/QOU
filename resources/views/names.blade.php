@extends('management')
@section('heading','أسماء الامتحانات')
@section('description','أضف الاسم مرة واحدة ليظهر ضمن خيارات جميع المواد.')
@section('page')
<div class="workspace">
<section class="panel stack"><h3>الأسماء المتاحة <small>{{$names->count()}}</small></h3>
@foreach($names as $type)
<div class="record"><strong>{{$type->name}}</strong><a href="/admin/create?type={{$type->id}}&amp;subject={{request()->integer('subject')}}">استخدام الاسم ←</a></div>
@endforeach</section>
<form method="post" class="panel stack" action="/admin/names">@csrf
<input type="hidden" name="subject" value="{{request()->integer('subject')}}">
<h3>إضافة اسم</h3><label>اسم الامتحان<input name="name" maxlength="120" required placeholder="مثال، امتحان تعويضي" value="{{old('name')}}"></label><button>حفظ ومتابعة</button></form>
</div>@endsection