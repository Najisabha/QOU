@extends('management')
@section('heading','إضافة امتحان')
@section('description','اختر المادة واسم الامتحان، ثم أضف الأسئلة وراجعها قبل النشر.')
@section('page')
@if(!$subjects->whereNotNull('code')->count())
<div class="panel bar"><strong>أضف مادة برقمها أولًا لتتمكن من نشر امتحان.</strong><a class="btn" href="/admin/subjects">+ إضافة مادة</a></div>
@else
<form class="stack" id="editor" action="/admin" method="post" enctype="multipart/form-data">@csrf
<section class="panel stack">
<h3 class="line"><small>١</small> بيانات الامتحان</h3>
<div class="pair">
<label>المادة<select name="subject_id" required><option value="">اختر المادة ورقمها</option>
@foreach($subjects as $s) @if($s->code!==null)<option value="{{$s->id}}" @selected(old('subject_id',request('subject'))==$s->id)>{{$s->code}} · {{$s->name}}</option>@endif @endforeach
</select><a href="/admin/subjects">إضافة مادة أو استكمال رقمها</a></label>
<label>اسم الامتحان<select name="exam_name_id" required><option value="">اختر اسم الامتحان</option>
@foreach($names as $type)<option value="{{$type->id}}" @selected(old('exam_name_id',request('type'))==$type->id)>{{$type->name}}</option>@endforeach
</select><a href="/admin/names" id="newName">+ إضافة اسم جديد</a></label>
</div></section>
<section class="panel stack">
<h3 class="line"><small>٢</small> أسئلة الامتحان</h3>
<div class="tabs">
<label><input type="radio" name="mode" value="file" @checked(old('mode','file')==='file')>استيراد من Excel</label>
<label><input type="radio" name="mode" value="manual" @checked(old('mode')==='manual')>إدخال يدوي</label></div>
<fieldset id="file" class="stack">
<label class="upload"><svg><use href="#paper"/></svg><strong>اختر ملف Excel أو اسحبه هنا</strong>
<span class="muted" id="filename">ملف بصيغة XLSX</span>
<input type="file" name="sheet" required accept=".xlsx"></label>
<div class="muted">يدعم ورقتَي «صح و خطأ» و«ضع دائرة» معًا، أو <a href="/template">تنزيل قالب الخيارات الأربعة</a></div>
<div id="summary" role="status" hidden></div>
<details id="preview" class="question" hidden>
<summary>معاينة الأسئلة والخيارات والإجابات وصفحات المرجع</summary>
<div class="stack">
<label>البحث في الأسئلة<input type="search" id="findQuestion" placeholder="اكتب جزءًا من السؤال"></label>
<div class="bar"><button id="prevQ" type="button">السابق</button><span id="position"></span><button id="nextQ" type="button">التالي</button></div>
<div id="sample" class="stack"></div>
</div></details>
<div id="review" aria-live="polite" class="stack"></div>
</fieldset>
<fieldset id="manual" class="stack" disabled hidden>
<div id="items" class="stack"></div><button type="button" id="add">+ إضافة سؤال</button>
</fieldset>
</section>
<div class="panel bar publish"><strong id="total"></strong><button id="publish">نشر الامتحان <svg><use href="#arrow"/></svg></button></div>
</form>
<template id="item"><section class="question stack"><div class="bar"><strong></strong><button type="button">حذف</button></div>
<select class="kind" aria-label="نوع السؤال"><option value="choice">ضع دائرة</option><option value="binary">صح وخطأ</option></select>
<input placeholder="نص السؤال" aria-label="نص السؤال" required maxlength="1000">
<div class="pair options">@foreach(range(1,4) as $n)<input placeholder="الخيار {{$n}}" aria-label="الخيار {{$n}}" required maxlength="1000">@endforeach</div>
<select required aria-label="الإجابة الصحيحة"><option value="">اختر الإجابة الصحيحة</option>@foreach(range(1,4) as $n)<option value="{{$n}}">الخيار {{$n}}</option>@endforeach</select></section></template>
<script>const previous={{ Illuminate\Support\Js::from(json_decode(old('packed','[]'),true) ?: [[]]) }}</script>
<script src="/admin.js?v=4"></script>
@endif
@endsection



