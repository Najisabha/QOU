@extends('management')
@section('heading','المواد')
@section('description','سجّل المادة مرة واحدة واربطها بعدة تخصصات وكليات من خلال «ربط بالتخصصات».')
@section('page')
<div class="workspace">
<section class="panel stack"><h3>المواد المسجّلة <small>{{$subjects->count()}}</small></h3>
<input type="search" id="findSubject" placeholder="ابحث عن مادة بالاسم أو الرقم" aria-label="بحث المواد">
@forelse($subjects as $subject)
<div class="record subjectRow"><div>{{$subject->name}}<p class="muted">{{$subject->code??'أكمل رقم المادة'}} · الساعات المعتمدة {{$subject->credit_hours}}</p><a href="/admin/subjects/{{$subject->id}}/majors">ربط بالتخصصات <small>{{$subject->major_count}}</small></a></div>
@if($subject->code!==null)<a href="/admin/create?subject={{$subject->id}}">+ إضافة امتحان</a>
@else<form class="line" style="max-width:55%" method="post" action="/admin/subjects/{{$subject->id}}">@csrf<input name="code" placeholder="رقم المادة" aria-label="رقم المادة" required maxlength="32"><button>حفظ</button></form>@endif</div>
@empty<p>أضف أول مادة لبدء إدراج الامتحانات.</p>@endforelse</section>
<form class="panel stack" method="post">@csrf<h3>إضافة مادة</h3>
<label>اسم المادة<input name="name" required maxlength="120" value="{{old('name')}}"></label>
<label>رقم المادة<input name="code" required maxlength="32" value="{{old('code')}}" placeholder="مثال 5301"></label>
<label>الساعات المعتمدة<input name="credit_hours" type="number" required min="1" max="99" value="{{old('credit_hours',3)}}"></label><button name="next" value="majors">حفظ وربط بالتخصصات</button>
<button class="secondary" name="next" value="exam">حفظ وإضافة امتحان</button></form></div>
<script>
document.querySelector('#findSubject').oninput=function(){
 for(const row of document.querySelectorAll('.subjectRow'))row.hidden=!row.textContent.toLowerCase().includes(this.value.trim().toLowerCase())
}
</script>
@endsection



