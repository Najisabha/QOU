@extends('layout')
@section('content')
@php
$diploma=isset($college)&&$college->name===\App\Http\Controllers\AcademicController::DIPLOMAS;
$heading=isset($major)?(isset($section)?$sectionLabel:($diploma?'مواد الدبلوم':'مواد التخصص')):(isset($college)?($diploma?'الدبلومات المتاحة':'التخصصات المتاحة'):'الكليات');
$prompt=isset($major)?'ابحث باسم المادة أو رقمها':(isset($college)?($diploma?'ابحث عن دبلوم':'ابحث عن تخصص'):'ابحث عن كلية');
@endphp
@isset($college)
@include('path')
<h1 class="catalog-title">{{$major->name??$college->name}}</h1>
@if($items->isNotEmpty())
<label class="search"><svg><use href="#search"/></svg><input type="search" id="query" placeholder="{{$prompt}}" aria-label="{{$prompt}}"></label>
@endif
@else
<section class="hero"><div>
<h1>تدرّب على امتحانات<br><span>جامعة القدس المفتوحة</span></h1>
<p>اختر كليتك ثم تخصصك للوصول إلى مواد خطتك وامتحاناتها.</p>
@if($items->isNotEmpty())
<label class="search"><svg><use href="#search"/></svg><input id="query" type="search" placeholder="{{$prompt}}" aria-label="البحث"></label>
@else
<a class="btn browse" href="/exams">تصفّح الامتحانات المتاحة <svg><use href="#arrow"/></svg></a>
@endif
</div><figure class="university"><img src="/study.svg" alt=""><figcaption lang="en" dir="ltr">Al-Quds Open University <b>QOU</b></figcaption></figure></section>

@endisset
<section class="catalog">
<div class="bar"><h2>{{$heading}} <small id="count">{{$items->count()}}</small></h2>
@if(session('admin'))<a href="{{isset($major)?'/admin/majors/'.$major->id.'/plan':(isset($college)?'/admin/colleges/'.$college->id:'/admin/colleges')}}">إدارة {{$heading}}</a>@endif</div>
<div class="grid">
@foreach($items as $item)
@php
$url=isset($major)?"/majors/$major->id/subjects/$item->id":(isset($college)?"/majors/$item->id":"/colleges/$item->id");
@endphp
<a class="panel entry" href="{{$url}}">
<div class="line"><b class="icon c{{$loop->index%6}}"><svg><use href="#{{isset($major)?'paper':(isset($college)?'book':'cap')}}"/></svg></b>
<h3>{{$item->name}} @isset($item->code)<small>{{$item->code}}</small>@endisset</h3></div>
<div class="meta">{{isset($major)?'عدد الامتحانات':(isset($college)?'عدد المواد':'عدد التخصصات')}} · {{$item->total}} @isset($item->credit_hours)<span>الساعات المعتمدة {{$item->credit_hours}}</span>@endisset</div>
<div class="start">{{isset($major)?'عرض الامتحانات':(isset($college)?(!$item->section_count?'عرض المواد':'عرض الخطة الدراسية'):($item->name===\App\Http\Controllers\AcademicController::DIPLOMAS?'عرض الدبلومات':'عرض التخصصات'))}}<svg><use href="#arrow"/></svg></div>
</a>
@endforeach</div>
@if($items->isEmpty())
<p class="panel muted">{{isset($major)?(!isset($section)?'لم تُضف مواد لهذا التخصص بعد.':'لم تُضف مواد إلى هذا القسم بعد.'):(isset($college)?'لم تُضف تخصصات لهذه الكلية بعد.':'لم تُضف الكليات بعد. يمكنك تصفّح الامتحانات المتاحة مباشرة.')}}</p>
@else
<p hidden id="empty">لا توجد نتائج مطابقة.</p>
<script>
const query=document.getElementById('query')
function filterEntries(){
 let count=0
 for(const entry of document.querySelectorAll('.entry')){
  entry.hidden=!entry.querySelector('h3').textContent.toLowerCase().includes(query.value.trim().toLowerCase())
  if(!entry.hidden)count++
 }
 document.getElementById('count').textContent=count
 document.getElementById('empty').hidden=count>0
}
query.oninput=filterEntries
window.onpageshow=filterEntries
</script>
@endif
</section>
@endsection




