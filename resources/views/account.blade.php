@extends('layout')
@section('content')
<form class="panel narrow stack" method="post">@csrf
<h2>{{$register?'إنشاء حساب':'تسجيل الدخول'}}</h2>
@if($register)<label>الاسم<input name="name" required maxlength="80"></label>@endif
<label>البريد الإلكتروني<input type="email" name="email" dir="ltr" required></label>
<label>كلمة المرور<input type="password" name="password" dir="ltr" required @if($register) minlength="8" placeholder="8 أحرف على الأقل" @endif></label>
@if($register)<label>تأكيد كلمة المرور<input type="password" name="password_confirmation" required dir="ltr"></label>@endif
<button>{{$register?'إنشاء حساب':'دخول'}}</button>
<a href="{{$register?'/login':'/register'}}">{{$register?'لديك حساب؟ سجّل الدخول':'مستخدم جديد؟ أنشئ حسابًا'}}</a></form>@endsection