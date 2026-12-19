@extends('management')
@section('heading','الكليات والخطط')
@section('description','اختر الكلية والتخصص والقسم، ثم أضف المواد إلى الخطة.')
@section('action')
@if($major)<a href="/majors/{{$major->id}}">معاينة للطلاب ←</a>@endif
@endsection
@section('page')
<section class="panel stack planner">
<div class="pickers">
@foreach(['college'=>'الكلية','major'=>'التخصص','section'=>'القسم'] as $key=>$title)
<div>
<div class="bar"><label for="{{$key}}"><small>{{$loop->iteration}}</small> {{$title}}</label>
@if($key==='college'||($key==='major'&&$college)||($key==='section'&&$major))
<button type="button" class="plus" data-create="{{$key}}" aria-label="إضافة {{$title}}">+ إضافة</button>
@endif</div>
@if($key==='college')
<select id="college"><option value="/admin/colleges">اختر الكلية</option>
@foreach($colleges as $c)<option value="/admin/colleges/{{$c->id}}" @selected($college?->id===$c->id)>{{$c->name}}</option>@endforeach</select>
@elseif($key==='major')
<select id="major" @disabled(!$college)><option value="/admin/colleges/{{$college?->id}}">اختر التخصص</option>
@foreach($majors as $m)<option value="/admin/majors/{{$m->id}}/plan" @selected($major?->id===$m->id)>{{$m->name}}</option>@endforeach</select>
@else
<select id="section" @disabled(!$available)>
@forelse($available as $slug=>$name)<option value="/admin/majors/{{$major->id}}/plan?section={{$slug}}" @selected($section===$slug)>{{$name}}</option>
@empty<option>{{$major?'مواد مباشرة دون أقسام':'اختر التخصص أولًا'}}</option>@endforelse</select>
@endif
</div>
@endforeach
</div>
<form class="quick" data-form="college" method="post" action="/admin/colleges" hidden>@csrf
<label>اسم الكلية<input required name="name" maxlength="150" value="{{old('name')}}"></label><button>إضافة الكلية</button></form>
@if($college)
<form class="quick" data-form="major" method="post" action="/admin/colleges/{{$college->id}}/majors" hidden>@csrf
<label>اسم التخصص<input name="name" required maxlength="150" value="{{old('name')}}"></label>
<label>بداية الخطة<select name="template"><option value="direct">بدون أقسام</option><option value="standard">الأقسام الستة الأساسية</option><option value="specialty">تخصصي إجباري واختياري</option></select></label>
<button>إضافة التخصص</button></form>
@endif
@if($major)
<form class="quick" data-form="section" method="post" action="/admin/majors/{{$major->id}}/sections" hidden>@csrf
<label>اسم القسم<input required name="section_name" maxlength="150" value="{{old('section_name')}}" placeholder="مثال، متطلبات التدريب"></label>
<button>إضافة القسم</button>
@if(!$available && $links)<p>ستنتقل مواد التخصص الحالية إلى هذا القسم الأول.</p>@endif</form>
@endif
</section>
@if(!$major)
<section class="panel stack"><h3>{{$college?'تخصصات الكلية':'الكليات'}} <small>{{($college?$majors:$colleges)->count()}}</small></h3>
@forelse(($college?$majors:$colleges) as $item)
<a class="record" href="{{$college?'/admin/majors/'.$item->id.'/plan':'/admin/colleges/'.$item->id}}"><span>{{$item->name}}</span><span class="muted">{{$college?'المواد':'التخصصات'}} · {{$item->total}} ←</span></a>
@empty<p>اضغط على «+ إضافة» لتسجيل {{$college?'أول تخصص':'أول كلية'}}.</p>@endforelse</section>
@else
<section class="panel stack planner">
<div class="bar"><h3>{{$available[$section]??'مواد التخصص'}} <small>{{$assigned->count()}}</small></h3><a href="/admin/subjects">المواد المشتركة ←</a></div>

<form method="post" action="/admin/majors/{{$major->id}}/courses" class="stack" id="existing">@csrf
<input type="hidden" name="mode" value="existing"><input type="hidden" name="section" value="{{$section}}">
<input id="filter" type="search" placeholder="ابحث باسم المادة أو رقمها" aria-label="بحث المواد">
<div class="courseList" hidden>
@foreach($subjects as $subject)
@continue(array_key_exists($subject->id,$links)&&$links[$subject->id]===$section)
<label class="option" data-search="{{$subject->code}} {{$subject->name}}"><input type="checkbox" name="subjects[]" value="{{$subject->id}}"><bdi>{{$subject->code}}</bdi> {{$subject->name}}
@if(isset($links[$subject->id]))<span class="muted">نقل من {{$available[$links[$subject->id]]??'قسم آخر'}}</span>@endif</label>
@endforeach
<p class="muted" id="noRows">لا توجد مواد أخرى مطابقة.</p>
</div>
<button id="link" disabled>ربط المواد المحددة</button>
</form>

</section>
<section class="panel stack"><div class="bar"><h3>المواد المضافة</h3><span class="muted">الساعات المعتمدة · {{$assigned->sum('credit_hours')}}</span></div>
@if($assigned->isEmpty())<p class="muted">لم تُضف مواد هنا بعد.</p>
@else
<div class="scroll"><table><thead><tr><th>الرقم</th><th>المادة</th><th>الساعات</th><th>الإجراءات</th></tr></thead><tbody>
@foreach($assigned as $subject)
<tr><td>{{$subject->code}}</td><td>{{$subject->name}}</td><td>{{$subject->credit_hours}}</td>
<td><form method="post" action="/admin/majors/{{$major->id}}/courses/{{$subject->id}}" class="line detach">@csrf @method('DELETE')
<input type="hidden" name="section" value="{{$section}}">
<a href="/admin/create?subject={{$subject->id}}">+ امتحان</a><button class="unlink">فصل</button></form></td></tr>
@endforeach</tbody></table></div>@endif</section>
@endif
<script src="/planner.js?v=2"></script>
@endsection
