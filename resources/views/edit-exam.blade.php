@extends('management')
@section('heading',$exam->subject)
@section('description'){{$exam->title}} · عدد الأسئلة {{count($exam->questions)}}@endsection
@section('action')<a href="/admin/exams">كل الامتحانات ←</a>@endsection
@section('page')
<link rel="stylesheet" href="/question-bank.css?v=2">
@php
    $url = '/admin/exams/'.$exam->id;
    $types = ['choice'=>'ضع دائرة','binary'=>'صح وخطأ'];
    $selected = old('type', $edit ? (isset($question[3])?'choice':'binary') : ($filter==='binary'?'binary':'choice'));
    $context = ['filter'=>$filter,'search'=>$search,'page'=>$rows->currentPage()];
    $back = $url.'?'.http_build_query($context).'#questions';
@endphp
<div class="bank-tools">
<button type="button" onclick="document.getElementById('import-bank').showModal()">↓ استيراد البيانات</button>
<a class="btn" href="{{$url}}/export">↑ تصدير البيانات</a>
<button type="button" class="clear-bank" @disabled(empty($exam->questions)) onclick="document.getElementById('clear-bank').showModal()">حذف الكل</button>
</div>
<dialog class="panel bank-dialog" id="import-bank" aria-labelledby="import-title">
<form class="stack" method="post" action="{{$url}}" enctype="multipart/form-data">
@csrf
<input type="hidden" name="action" value="import">
<input type="hidden" name="version" value="{{$version}}">
<h2 id="import-title">استيراد أسئلة من Excel</h2>
<a class="btn" href="/template">تنزيل قالب Excel (.xlsx)</a>
<div>استبدل صفَّي المثال بأسئلتك واترك عناوين الأعمدة كما هي. لأسئلة صح وخطأ اكتب «صح» و«خطأ» في الخيارين الأول والثاني واترك الثالث والرابع فارغين.</div>
<label>ملف الأسئلة<input type="file" name="sheet" accept=".xlsx" required></label>
<div class="muted">ستُضاف جميع الصفوف إلى الأسئلة الحالية، بما فيها الأسئلة المكرّرة.</div>
<div class="bar"><button>استيراد الأسئلة</button><button type="button" class="secondary" onclick="this.closest('dialog').close()">إلغاء</button></div>
</form>
</dialog>
<dialog class="panel bank-dialog" id="clear-bank" aria-labelledby="clear-title">
<form class="stack" method="post" action="{{$url}}">
@csrf
<input type="hidden" name="action" value="clear">
<input type="hidden" name="version" value="{{$version}}">
<h2 id="clear-title">حذف جميع الأسئلة؟</h2>
<strong>{{$exam->subject}} · {{$exam->title}}</strong>
<div>سيُحذف كل ما في البنك ({{count($exam->questions)}} سؤالًا) حتى الأسئلة خارج نتائج البحث. سيبقى الامتحان ونتائج الطلاب. لا يمكن التراجع عن الحذف.</div>
<a href="{{$url}}/export">تنزيل نسخة Excel قبل الحذف</a>
<div class="bar"><button type="button" class="secondary" autofocus onclick="this.closest('dialog').close()">إلغاء</button><button class="clear-bank" name="confirm" value="yes">تأكيد حذف الكل</button></div>
</form>
</dialog>
<section class="panel exam-name">
<form method="post" action="{{$url}}" class="exam-tools">
@csrf
<input type="hidden" name="version" value="{{$version}}">
<label>اسم الامتحان<input name="title" required maxlength="255" value="{{$exam->title}}"></label>
<div class="exam-actions"><button class="secondary" name="action" value="title">حفظ الاسم</button>
<a href="/exam/{{$exam->id}}">معاينة الامتحان ←</a></div>
</form>
</section>
<details id="editor" class="panel" @if($edit || old('action')==='add') open @endif>
<summary style="cursor:pointer;color:var(--green);font-weight:bold">{{$edit ? 'تعديل السؤال '.$edit : '+ إضافة سؤال'}}</summary>
<form method="post" action="{{$url}}" class="stack" style="margin-top:16px">
@csrf
<input type="hidden" name="version" value="{{$version}}">
<input type="hidden" name="number" value="{{$edit}}">
<input type="hidden" name="action" value="{{$edit?'edit':'add'}}">
<fieldset class="type-picker" id="kind">
<legend>نوع السؤال</legend>
@foreach($types as $value=>$label)
<label><input type="radio" name="type" value="{{$value}}" @checked($selected===$value)> {{$label}}</label>
@endforeach
</fieldset>
<label>نص السؤال<textarea name="text" required rows="3" maxlength="1000" style="display:block;width:100%;font:inherit;border:1px solid var(--border);border-radius:10px;padding:10px">{{old('text',$question[0]??'')}}</textarea></label>

<div class="stack" id="choices">
@for($i=1;$i<=4;$i++)
<label>الخيار {{$i}}<input required maxlength="1000" name="options[]" value="{{old('options.'.($i-1),$question[$i]??'')}}"></label>
@endfor
</div>
<label>الإجابة الصحيحة<select id="answer" name="answer" required>
<option value="">اختر الإجابة</option>
@for($i=1;$i<=4;$i++)
<option value="{{$i}}" @selected(old('answer',$question[5]??'')==$i)>الخيار {{$i}}</option>
@endfor
</select></label>
<label>صفحة المرجع (اختياري)<input name="reference" maxlength="100" value="{{old('reference',$question[6]??'')}}"></label>
<div class="bar"><button>{{$edit?'حفظ التعديل':'إدراج السؤال'}}</button><a href="{{$back}}">إلغاء</a></div>
</form>
</details>
<script>
const kind = document.getElementById('kind'), answer = document.getElementById('answer'), choices = document.getElementById('choices')
function updateKind() {
    const binary = kind.querySelector(':checked').value === 'binary'
    choices.hidden = binary
    choices.querySelectorAll('input').forEach(input => input.disabled = binary)
    for (let i=1; i<=4; i++) {
        const item = answer.options[i]
        item.disabled = item.hidden = binary && i>2
        item.textContent = binary && i<=2 ? (i===1?'صح':'خطأ') : 'الخيار '+i
    }
}
kind.onchange = () => { answer.value = ''; updateKind() }
updateKind()
</script>
<section id="questions" class="panel stack">
<h2>بنك الأسئلة</h2>
<div class="bank-tabs" role="group" aria-label="تصفية الأسئلة حسب النوع">
@foreach(['all'=>'الكل'] + $types as $value=>$label)
<a href="{{$url}}?{{http_build_query(['filter'=>$value,'search'=>$search])}}#questions" @if($filter===$value) aria-current="true" @endif>{{$label}} <span>{{$counts[$value]}}</span></a>
@endforeach
</div>
<form class="bank-search" method="get" action="{{$url}}#questions">
<input type="hidden" name="filter" value="{{$filter}}">
<input type="search" name="search" aria-label="بحث في الأسئلة" placeholder="ابحث برقم السؤال أو نصه" value="{{$search}}">
<button><svg><use href="#search"/></svg>بحث</button>
@if($search!=='')<a href="{{$url}}?filter={{$filter}}#questions">مسح</a>@endif
</form>
@forelse($rows as $i=>$q)
<article class="bank-row">
<div class="bank-top">
<span>سؤال {{$i+1}}</span>
<span class="kind-badge {{isset($q[3])?'choice':'binary'}}">{{isset($q[3])?'ضع دائرة':'صح وخطأ'}}</span>
<div class="exam-actions">
<a href="{{$url}}?{{http_build_query(['edit'=>$i+1]+$context)}}#editor" aria-label="تعديل السؤال {{$i+1}}">تعديل</a>
<form method="post" action="{{$url}}" onsubmit="return confirm('حذف السؤال رقم {{$i+1}}؟')">
@csrf
<input type="hidden" name="version" value="{{$version}}">
<input type="hidden" name="number" value="{{$i+1}}">
<button name="action" value="remove" class="unlink" aria-label="حذف السؤال {{$i+1}}">حذف</button>
</form></div></div>
<strong>{{$q[0]}}</strong>
<div class="bank-answer">✓ الإجابة الصحيحة <b>{{$q[$q[5]]}}</b></div>
@if(isset($q[3]))
<details><summary>عرض الخيارات</summary>
<ol>@foreach(array_slice($q,1,4) as $option)<li>{{$option}}</li>@endforeach</ol>
</details>
@endif
</article>
@empty
<p>لا توجد أسئلة مطابقة.</p>
@endforelse
@include('pager')
</section>
<form class="panel bar" method="post" action="{{$url}}" onsubmit="return confirm('حذف الامتحان وكل أسئلته نهائيًا؟ لا يمكن التراجع عن الحذف.')">
@csrf
<input type="hidden" name="version" value="{{$version}}">
<span class="muted">لا يمكن حذف امتحان له نتائج مسجّلة.</span>
<button name="action" value="delete" class="unlink">حذف الامتحان</button>
</form>
@endsection
