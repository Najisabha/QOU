@extends('management')
@section('heading',$college? $college->name : 'الكليات والخطط')
@section('description',$college?'أضف تخصصًا ثم اختر مواد خطته الدراسية.':'اختر كلية لإدارة تخصصاتها وخططها الدراسية.')
@section('action')
@if($college)<a href="/admin/colleges">جميع الكليات ←</a>@endif
@endsection
@section('page')
<div class="workspace">
<section class="panel stack">
<h3>{{$college?'التخصصات':'الكليات'}} <small>{{$items->count()}}</small></h3>
@forelse($items as $item)
<a class="record" href="{{$college?'/admin/majors/'.$item->id.'/plan':'/admin/colleges/'.$item->id}}">
<div>{{$item->name}}<p class="muted">{{$college?'عدد المواد':'عدد التخصصات'}} · {{$item->total}}</p></div>
<span>{{$college?'إدارة المواد':'إدارة التخصصات'}} ←</span></a>
@empty<p class="muted">{{$college?'أضف أول تخصص في الكلية.':'أضف أول كلية للبدء.'}}</p>@endforelse
</section>
<form class="panel stack" method="post" action="{{$college?'/admin/colleges/'.$college->id.'/majors':'/admin/colleges'}}">@csrf
<h3>{{$college?'إضافة تخصص':'إضافة كلية'}}</h3>
<label>{{$college?'اسم التخصص':'اسم الكلية'}}<input required name="name" value="{{old('name')}}" maxlength="150"></label>
<button>{{$college?'حفظ واختيار المواد':'حفظ وإضافة التخصصات'}}</button>
</form></div>
@endsection
