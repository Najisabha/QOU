@extends('layout')
@section('content')
<link rel="stylesheet" href="/quiz.css">
<div class="taking @isset($score) reviewed @endisset">
@unless(isset($score))
<aside class="panel stack clock">
<strong>الوقت المتبقي</strong>
<output dir="ltr" role="timer" id="timer">--:--:--</output>
<div><span id="progress">{{count($answers)}}</span> من {{count($questions)}} إجابة</div>
<progress value="{{count($answers)}}" max="{{count($questions)}}"></progress>
<span id="state" class="muted" role="status"></span>
<button form="quiz">تسليم الامتحان</button>
</aside>
@endunless
<form id="quiz" class="stack" method="post" action="/exam/{{$exam->id}}">@csrf
<h2>{{$exam->subject}} · {{$exam->title}}</h2>
@isset($score)
<section class="panel"><h2>نتيجتك {{$score}} من {{count($questions)}} ({{round(100*$score/count($questions))}}٪)</h2>
@if($remaining<=0)انتهى الوقت. تم احتساب الإجابات المحفوظة.@endif
<p>بدون إجابة · {{count($questions)-count($answers)}}</p></section>
@else
<input type="hidden" name="run" value="{{$run['token']}}">
@endisset
@foreach($questions as $i=>$q)
<section class="panel stack"><h3>{{$i+1}}. <bdi>{{$q[0]}}</bdi></h3>
@for($j=1;$j<=($q[3]===null?2:4);$j++)
<label class="option @isset($score) {{$q[5]==$j?'good':(($answers[$i]??null)==$j?'bad':'')}} @endisset">
<input type="radio" name="answers[{{$i}}]" value="{{$j}}" data-index="{{$i}}" @disabled(isset($score)) @checked(($answers[$i]??null)==$j)>
<bdi>{{$q[$j]}}</bdi>
@isset($score) {{$q[5]==$j?'✓ الإجابة الصحيحة':(($answers[$i]??null)==$j?'✗ إجابتك':'')}} @endisset</label>
@endfor
@isset($score)
@if(isset($q[6]))<div class="line muted"><svg><use href="#book"/></svg>صفحة المرجع <bdi>{{$q[6]}}</bdi></div>@endif
@endisset
</section>@endforeach
@isset($score)<a class="btn" href="/exam/{{$exam->id}}">إعادة المحاولة</a><a href="/exams">العودة للامتحانات</a>@else<button>تسليم الامتحان</button>@endisset</form></div>
@unless(isset($score))
<script>const seconds={{max(0,$run['deadline']-now()->timestamp)}}</script>
<script src="/quiz.js"></script>
@endunless
@endsection

