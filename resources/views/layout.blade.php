<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>جامعة القدس المفتوحة · QOU</title>
<link rel="icon" type="image/png" href="/qou-162.png">
@if(app()->environment('local') && PHP_SAPI === 'cli-server')
<style>{!! file_get_contents(public_path('style.css')) !!}</style>
@else
<link rel="stylesheet" href="/style.css?v=college1">
@endif
@if((request()->is('/') || request()->is('colleges/*', 'majors/*')) && !session('admin') && auth()->guest())
<script type="speculationrules">
{
  "prerender": [{
    "where": {"selector_matches": "a.entry[href^='/colleges/'], a.entry[href^='/majors/'], a.browse[href='/exams']"},
    "eagerness": "moderate"
  }]
}
</script>
@endif
<body>
<svg style="display:none" xmlns="http://www.w3.org/2000/svg">
@foreach([
'cap'=>'M1 9l11-5 11 5-11 5z M5 11v6q7 5 14 0v-6 M22 10v7',
'arrow'=>'M21 12H3m7-7-7 7 7 7',
'search'=>'M17 17l5 5 M19 11a8 8 0 1 1-16 0 8 8 0 1 1 16 0',
'book'=>'M12 6Q7 3 2 5v14q5-2 10 1 5-3 10-1V5q-5-2-10 1v14',
'pc'=>'M2 4h20v13H2zM12 17v4m-5 0h10',
'calc'=>'M5 2h14v20H5zM8 6h8M9 11h.2m5 0h.2M9 15h.2m5 0h.2M9 18h.2m5 0h.2',
'math'=>'M4 7h6M7 4v6M15 7h6M4 15l6 6m0-6-6 6M15 16h6m-6 4h6',
'chart'=>'M3 20h18M5 16v-4h3v4m3 0V8h3v8m3 0V4h3v12',
'globe'=>'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0M2 12h20M12 2q-9 10 0 20 9-10 0-20',
'paper'=>'M5 2h10l4 4v16H5zM9 10h6m-6 4h6m-6 4h3',
'user'=>'M14 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0M2 21q0-7 8-7t8 7M20 8v6m-3-3h6'
] as $key=>$d)<symbol id="{{$key}}" viewBox="0 0 24 24"><path d="{{$d}}"/></symbol>@endforeach
</svg>
<header><nav class="wrap"><a class="logo" href="/"><img src="/qou-162.png" alt="شعار جامعة القدس المفتوحة" width="54" height="54"><span><bdi lang="en">QOU</bdi></span></a>
<a class="navlink" href="/">الكليات</a><a class="navlink" href="/exams">الامتحانات</a>
<div class="actions">
@if(session('admin') || auth()->check())
<a href="{{session('admin')?'/admin':'/history'}}">{{session('admin')?'لوحة الإدارة':'نتائجي'}}</a>
<form method="post" action="/logout">@csrf<button>خروج</button></form>
@else
<a href="/login">تسجيل الدخول</a><a class="btn" href="/register"><svg><use href="#user"/></svg>إنشاء حساب</a>
@endif
</div></nav></header>
<main class="wrap">
@if($errors->any())<p class="error">{{$errors->first()}}</p>@endif
@if(session('notice'))<p class="panel">{{session('notice')}}</p>@endif
@yield('content')</main>
<footer>منصة تدريبية مستقلة لطلبة جامعة القدس المفتوحة</footer></body></html>



