@extends('layout')
@section('content')
<link rel="stylesheet" href="/quiz.css">
<div class="wide stack">
<a href="/exams">→ جميع الامتحانات</a>
<h2>{{$exam->subject}} · {{$exam->title}}</h2>
@if($active)
<section class="panel stack"><h3>لديك محاولة مفتوحة</h3>
<a class="btn" href="/exam/{{$exam->id}}/take">{{$active['deadline']>now()->timestamp?'متابعة الامتحان':'عرض نتيجة المحاولة المنتهية'}}</a></section>
@elseif(empty($totals))
<p class="panel">لا يمكن بدء هذا الامتحان حاليًا. يلزم توفر 5 أسئلة على الأقل.</p>
@else
<form class="panel stack" method="post" action="/exam/{{$exam->id}}/start">@csrf
<label><strong>عدد الأسئلة الإجمالي</strong>
<select name="total" required aria-controls="distribution">
<option value="">اختر عدد الأسئلة</option>
@foreach($totals as $size)
<option value="{{$size}}" @selected(old('total')==$size)>{{$size}}</option>
@endforeach
</select></label>
<section id="distribution" class="stack" hidden>
<h3>توزيع الأسئلة</h3>
<div class="fields">
@foreach(['binary'=>'صح وخطأ','choice'=>'ضع دائرة'] as $type=>$label)
<label>{{$label}}<input required name="{{$type}}" type="number" min="0" data-limit="{{$counts[$type]}}" max="{{$counts[$type]}}" value="{{old($type)}}" @readonly(!$counts[$type])><span class="muted">المتاح {{$counts[$type]}}</span></label>
@endforeach
</div>
<p class="muted">عدّل عدد أحد النوعين ليُحسب الباقي تلقائيًا. تُسحب الأسئلة عشوائيًا من كل نوع.</p>
</section>
<h3>مدة الامتحان</h3>
<div class="fields">
<label>الساعات<input type="number" name="hours" min="0" max="2" required value="{{old('hours',1)}}"></label>
<label>الدقائق<input type="number" name="minutes" min="0" max="59" required value="{{old('minutes',0)}}"></label>
</div>
<p class="muted">من دقيقة إلى ساعتين. عند انتهاء الوقت تُسلّم الإجابات المحفوظة تلقائيًا.</p>
<button>بدء الامتحان</button></form>
<script>
const form=document.querySelector('main form'), fields=form.elements
function check(){
 if(+fields.hours.value===2)fields.minutes.value=0
 fields.minutes.readOnly=+fields.hours.value===2
 fields.hours.setCustomValidity(+fields.hours.value+ +fields.minutes.value===0?'الحد الأدنى دقيقة واحدة':'')
 }
const {total,binary,choice}=fields
function distribute(changed){
 const n=Number(total.value)
 const valid=total.value!==''
 document.getElementById('distribution').hidden=!valid
 for(const [field,other] of [[binary,choice],[choice,binary]]){
  field.disabled=!valid
  if(!valid){field.value='';continue}
  field.min=Math.max(0,n-Number(other.dataset.limit))
  field.max=Math.min(n,Number(field.dataset.limit))
 }
 if(!valid)return
 if(changed===total){
  binary.value=Math.max(+binary.min,Math.min(+binary.max,Math.floor(n/2)))
  choice.value=n-Number(binary.value)
 }else if(changed.validity.valid){
  const other=changed===binary?choice:binary
  other.value=n-changed.valueAsNumber
 }
}
form.oninput=({target})=>{
 if([binary,choice].includes(target))distribute(target)
 check()
}
total.onchange=()=>distribute(total)
distribute(binary.value!==''&&choice.value!==''?binary:total)
check()
</script>
@endif</div>@endsection


