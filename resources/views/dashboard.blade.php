@extends('management')
@section('heading','نظرة عامة')
@section('description','تابع الامتحانات المنشورة ونشاط الطلاب على المنصة.')
@section('action')<a class="btn" href="{{$subjects?'/admin/create':'/admin/subjects'}}">+ {{$subjects?'إضافة امتحان':'إضافة مادة'}}</a>@endsection
@section('page')
<div class="metrics">
@foreach([['book','المواد',$subjects,'/admin/subjects'],['paper','الامتحانات',$exams->total(),'#published'],['user','المستخدمون',$users,'/admin/users'],['chart','المحاولات',$attempts,'/admin/users']] as [$icon,$label,$number,$url])
<a href="{{$url}}" class="panel"><span class="icon c{{$loop->index}}"><svg><use href="#{{$icon}}"/></svg></span><div>{{$label}}<strong>{{$number}}</strong></div></a>
@endforeach</div>
<section class="panel stack" id="published">
<div class="bar"><h3>الامتحانات المنشورة</h3><a href="/admin/names">إدارة أسماء الامتحانات ←</a></div>
@if($exams->isEmpty())
<div class="welcome"><svg><use href="#cap"/></svg>
<h2>{{$subjects?'أضف امتحانك الأول':'ابدأ بإضافة مادة'}}</h2>
<p>{{$subjects?'اختر المادة واسم الامتحان ثم أدخل الأسئلة يدويًا أو من ملف Excel.':'سجّل اسم المادة ورقمها، ثم اختر امتحانًا نصفيًا أو نهائيًا أو أضف اسمًا جديدًا.'}}</p>
<a href="{{$subjects?'/admin/create':'/admin/subjects'}}" class="btn">{{$subjects?'إضافة امتحان':'تسجيل مادة'}} <svg><use href="#arrow"/></svg></a></div>
@else
<div class="scroll"><table><thead><tr><th>المادة</th><th>رقم المادة</th><th>اسم الامتحان</th><th>الأسئلة</th><th>معاينة</th></tr></thead>
<tbody>@foreach($exams as $exam)<tr><td>{{$exam->subject}}</td><td>{{$exam->code}}</td><td>{{$exam->title}}</td><td>{{$exam->question_count}}</td><td><a href="/exam/{{$exam->id}}">عرض ←</a></td></tr>@endforeach</tbody></table></div>
@include('pager',['rows'=>$exams])
@endif</section>
@endsection