@extends('layout')
@section('content')
@isset($major)
@include('path')
<h1 class="catalog-title">{{$subject->name}} <small>{{$subject->code}}</small> <small>الساعات المعتمدة {{$subject->credit_hours}}</small></h1>
@else
<div class="trail"><a href="/">الكليات</a> / كل الامتحانات</div>
@endisset
<label class="search"><svg><use href="#search"/></svg><input id="query" type="search" placeholder="ابحث عن مادة أو امتحان..." aria-label="البحث"></label>
<section id="exams" style="margin-top:24px"><div class="bar"><h2>الامتحانات المتاحة <small id="count">{{$exams->count()}}</small></h2>
<select id="subject" @isset($major) hidden @endisset aria-label="تصفية حسب المادة"><option value="">كل المواد</option>@foreach($exams->pluck('subject')->unique() as $s)<option>{{$s}}</option>@endforeach</select></div>
<div class="grid">
@foreach($exams as $exam)
@php($i=$loop->index%6)
<article data-subject="{{$exam->subject}}" class="panel">
<div class="line"><b class="icon c{{$i}}"><svg><use href="#{{['pc','book','calc','math','globe','chart'][$i]}}"/></svg></b>
<div><h3>{{$exam->subject}} @if($exam->code)<small>{{$exam->code}}</small>@endif</h3><div class="muted">{{$exam->title}}</div></div></div>
<div class="meta"><svg><use href="#paper"/></svg>{{ $exam->question_count }} سؤال @if($exam->demo)<span>نموذج تدريبي</span>@endif</div>
<a href="/exam/{{$exam->id}}" class="start">ابدأ الامتحان <svg><use href="#arrow"/></svg></a></article>
@endforeach</div>
<p id="empty" hidden>{{$exams->isEmpty()?'لا توجد امتحانات منشورة حاليًا.':'لا توجد امتحانات مطابقة. جرّب مادة أخرى.'}}</p></section>
<script>
const search=document.querySelector('#query'),filter=document.querySelector('#subject')
function update(){
let n=0
for(const item of document.querySelectorAll('article')){
item.hidden=!!((filter.value && item.dataset.subject!==filter.value)||!item.querySelector('.line').textContent.toLowerCase().includes(search.value.trim().toLowerCase()))
if(!item.hidden)n++
}
document.querySelector('#count').textContent=n
document.querySelector('#empty').hidden=n>0
}
search.oninput=filter.onchange=update
window.onpageshow=update
</script>@endsection







