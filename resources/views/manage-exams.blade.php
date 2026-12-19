@extends('management')
@section('heading','إدارة الامتحانات')
@section('description','اختر امتحانًا لتعديل اسمه وإدارة أسئلته أو حذفه.')
@section('action')<a class="btn" href="/admin/create">+ إضافة امتحان</a>@endsection
@section('page')
<style>
.exam-filters{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,1fr) auto;gap:16px;align-items:end}
.exam-filters .actions{white-space:nowrap;min-height:46px}
.exam-filters select{cursor:pointer}
@media(max-width:720px){.exam-filters{grid-template-columns:minmax(0,1fr);gap:10px}.exam-filters button{flex:1}}
</style>
<form class="panel exam-filters" method="get" action="/admin/exams">
<label>المادة
<input type="search" name="search" value="{{$search}}" placeholder="ابحث برقم المادة أو اسمها">
</label>
<label>نوع الامتحان
<select name="type" onchange="this.form.requestSubmit()">
<option value="">كل الأنواع</option>
@foreach($types as $title)
<option value="{{$title}}" @selected($type === $title)>{{$title}}</option>
@endforeach
</select>
</label>
<div class="actions">
<button type="submit"><svg><use href="#search"/></svg>بحث</button>
@if($search !== '' || $type !== '')<a href="/admin/exams">مسح</a>@endif
</div>
</form>
<section class="panel stack">
@forelse($exams as $exam)
<div class="bar">
<div><strong>{{$exam->subject}} · {{$exam->title}}</strong>
<div class="muted">{{$exam->code}} · عدد الأسئلة {{$exam->question_count}}</div></div>
<a class="btn" href="/admin/exams/{{$exam->id}}">إدارة الأسئلة</a>
</div>
@empty
<p>{{$search !== '' || $type !== '' ? 'لا توجد امتحانات مطابقة للبحث.' : 'لا توجد امتحانات منشورة.'}}</p>
@endforelse
@include('pager',['rows'=>$exams])
</section>
@endsection
