<?php

use App\Http\Controllers\AcademicController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\ManageExamController;
use App\Models\Exam;
use App\Models\User;
use App\Workbook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

Route::pattern('college', '[0-9]+');
Route::pattern('major', '[0-9]+');
Route::pattern('subject', '[0-9]+');
Route::controller(AcademicController::class)->group(function () {
    Route::get('/', 'home');
    Route::get('/colleges/{college}', 'programs');
    Route::get('/majors/{major}', 'plan');
    Route::get('/majors/{major}/sections/{section}', 'courses');
    Route::get('/majors/{major}/subjects/{subject}', 'exams');
    Route::get('/admin/colleges/{college?}', 'manage');
    Route::post('/admin/colleges', 'createCollege');
    Route::post('/admin/colleges/{college}/majors', 'createMajor');
    Route::get('/admin/subjects/{subject}/majors', 'assign');
    Route::post('/admin/subjects/{subject}/majors', 'syncMajors');
    Route::post('/admin/majors/{major}/sections', 'createSection');
    Route::post('/admin/majors/{major}/courses', 'addCourses');
    Route::delete('/admin/majors/{major}/courses/{subject}', 'detach');
    Route::get('/admin/majors/{major}/plan', 'edit');
    Route::post('/admin/majors/{major}/plan', 'save');
});
Route::get('/exams', fn () => view('exams', ['exams' => Exam::catalog()->orderBy('demo')->orderByDesc('id')->get()]));
Route::get('/login', fn () => view('account', ['register' => false]))->name('login');
Route::get('/register', fn () => view('account', ['register' => true]));
Route::post('/{action}', function (Request $r, string $action) {
    $signup = $action === 'register';
    $data = $r->validate(['email' => 'required|email|max:200', 'password' => $signup ? 'required|string|min:8|max:72|confirmed' : 'required|string', ...($signup ? ['name' => 'required|string|max:80'] : [])], ['required' => 'أكمل الحقول المطلوبة', 'email' => 'تحقق من البريد الإلكتروني', 'confirmed' => 'كلمتا المرور غير متطابقتين', 'min' => 'استخدم 8 أحرف على الأقل']);
    $data['email'] = strtolower($data['email']);
    $admin = $data['email'] === config('quiz.email');
    if ($signup && ($admin || User::whereEmail($data['email'])->exists())) {
        return back()->withErrors(['email' => 'هذا البريد مستخدم بالفعل']);
    }
    if ($admin) {
        if (! config('quiz.password') || ! hash_equals(config('quiz.password'), $data['password'])) {
            return back()->withErrors(['email' => 'بيانات الدخول غير صحيحة']);
        }
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        $r->session()->put('admin', true);

        return redirect('/admin');
    }
    if ($signup) {
        Auth::login(User::create($data));
    } elseif (! Auth::attempt($data)) {
        return back()->withErrors(['email' => 'بيانات الدخول غير صحيحة']);
    }
    $r->session()->forget('admin');
    $r->session()->regenerate();

    return redirect('/');
})->whereIn('action', ['register', 'login'])->middleware('throttle:10,1');
Route::post('/logout', function (Request $r) {
    Auth::logout();
    $r->session()->invalidate();
    $r->session()->regenerateToken();

    return redirect('/');
});
Route::get('/history', fn () => view('history', ['rows' => DB::table('attempts')->join('exams', 'exams.id', '=', 'exam_id')->where('user_id', Auth::id())->latest()->get()]))->middleware('auth');
Route::get('/exam/{exam}', [ExamController::class, 'setup']);
Route::post('/exam/{exam}/start', [ExamController::class, 'start'])->block();
Route::get('/exam/{exam}/take', [ExamController::class, 'take'])->block();
Route::post('/exam/{exam}/save', [ExamController::class, 'save'])->block();
Route::post('/exam/{exam}', [ExamController::class, 'submit'])->block();

Route::get('/admin/exams', [ManageExamController::class, 'index']);
Route::get('/admin/exams/{id}/export', [ManageExamController::class, 'export'])->whereNumber('id');
Route::get('/admin/exams/{id}', [ManageExamController::class, 'edit'])->whereNumber('id');
Route::post('/admin/exams/{id}', [ManageExamController::class, 'save'])->whereNumber('id');

Route::get('/admin/subjects', function () {
    abort_unless(session('admin'), 403);

    $subjects = DB::table('subjects')->select('subjects.*')
        ->selectSub(DB::table('major_subject')->selectRaw('count(*)')->whereColumn('subject_id', 'subjects.id'), 'major_count')
        ->orderBy('name')->get();

    return view('subjects', compact('subjects'));
});
Route::post('/admin/subjects', function (Request $r) {
    abort_unless(session('admin'), 403);
    $r->validate(['code' => 'required|string|max:32|unique:subjects,code', 'name' => 'required|string|max:120', 'credit_hours' => 'sometimes|integer|between:1,99'], ['*' => 'تحقق من اسم المادة ورقمها، رقم المادة يجب أن يكون فريدًا.']);
    $id = DB::table('subjects')->insertGetId($r->only('name', 'code', 'credit_hours'));

    if ($r->input('next') === 'majors') {
        return redirect("/admin/subjects/$id/majors")->with('notice', 'تم حفظ المادة. اختر التخصصات التي تدرسها.');
    }

    return redirect('/admin/create?subject='.$id)->with('notice', 'تمت إضافة المادة. اختر اسم الامتحان.');
});
Route::post('/admin/subjects/{id}', function (Request $r, int $id) {
    abort_unless(session('admin'), 403);
    $r->validate(['code' => 'required|string|max:32|unique:subjects,code'], ['*' => 'أدخل رقم مادة غير مستخدم']);
    abort_unless(DB::table('subjects')->where('id', $id)->whereNull('code')->update(['code' => $r->code]), 404);

    return redirect('/admin/create?subject='.$id)->with('notice', 'تم حفظ رقم المادة');
});
Route::get('/admin', function () {
    abort_unless(session('admin'), 403);

    return view('dashboard', [
        'subjects' => DB::table('subjects')->count(),
        'users' => DB::table('users')->count(),
        'attempts' => DB::table('attempts')->count(),
        'exams' => Exam::catalog()->latest('id')->paginate(10),
    ]);
});
Route::get('/admin/create', function () {
    abort_unless(session('admin'), 403);

    return view('admin', ['subjects' => DB::table('subjects')->orderBy('name')->get(), 'names' => DB::table('exam_names')->orderBy('id')->get()]);
});
Route::get('/admin/names', function () {
    abort_unless(session('admin'), 403);

    return view('names', ['names' => DB::table('exam_names')->orderBy('id')->get()]);
});
Route::post('/admin/names', function (Request $r) {
    abort_unless(session('admin'), 403);
    $r->validate(['name' => 'required|string|max:120|unique:exam_names,name'], ['*' => 'اكتب اسمًا جديدًا غير مكرر حتى 120 حرفًا']);
    $id = DB::table('exam_names')->insertGetId(['name' => $r->name]);

    return redirect('/admin/create?'.http_build_query(['type' => $id, 'subject' => $r->integer('subject')]))->with('notice', 'تم حفظ اسم الامتحان');
});
Route::get('/admin/users', function (Request $r) {
    abort_unless(session('admin'), 403);
    $term = trim($r->string('q')->toString());
    $users = DB::table('users')->select('users.id', 'users.name', 'users.email', 'users.created_at')
        ->selectSub(DB::table('attempts')->selectRaw('count(*)')->whereColumn('user_id', 'users.id'), 'attempt_count')
        ->selectSub(DB::table('attempts')->selectRaw('max(created_at)')->whereColumn('user_id', 'users.id'), 'last_attempt')
        ->when($term !== '', fn ($query) => $query->where('users.name', 'like', "%$term%")->orWhere('users.email', 'like', "%$term%"))
        ->latest('id')->paginate(15)->withQueryString();

    return response()->view('users', compact('users', 'term'))->header('Cache-Control', 'private, no-store');
});
Route::get('/template', function () {
    abort_unless(session('admin'), 403);

    return Workbook::download();
});
Route::post('/admin/{step?}', function (Request $r, ?string $step = null) {
    abort_unless(session('admin'), 403);
    $preview = $step === 'preview';
    if (! $preview) {
        $r->validate(['subject_id' => 'required|integer|exists:subjects,id', 'exam_name_id' => 'required|integer|exists:exam_names,id', 'mode' => 'required|in:file,manual'], ['*' => 'تحقق من المادة واسم الامتحان']);
    }
    if ($preview) {
        $r->validate(['subject_id' => 'required|integer|exists:subjects,id']);
    }
    $subject = DB::table('subjects')->whereNotNull('code')->find($r->subject_id);
    if (! $subject) {
        throw ValidationException::withMessages(['subject_id' => 'اختر مادة مسجلة برقمها أولًا']);
    }
    if ($preview || $r->mode === 'file') {
        $r->validate(['sheet' => 'required|file|extensions:xlsx'], ['*' => 'اختر ملف Excel صالحًا بصيغة xlsx']);
        try {
            $result = Workbook::read($r->file('sheet')->getRealPath());
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw ValidationException::withMessages(['sheet' => 'تعذّرت قراءة الملف. تحقق من صيغة xlsx وحجم الملف.']);
        }
        if ($preview) {
            return response()->json($result)->header('Cache-Control', 'private, no-store');
        }
        if ($result['issues']) {
            throw ValidationException::withMessages(['sheet' => $result['issues']]);
        }
        $rows = $result['questions'];
        $fixes = json_decode($r->input('fixes', '{}'), true);
        foreach ($result['missing'] as $item) {
            $i = $item['index'];
            $answer = $fixes[$i] ?? null;
            if (in_array($answer, range(1, count($item['options'])), true)) {
                $rows[$i][5] = $answer;
            } else {
                throw ValidationException::withMessages(['sheet' => 'لم تُدرج إجابة صحيحة · '.$item['source']]);
            }
        }
        $rows = array_values($rows);
    } else {
        $rows = $r->has('packed') ? json_decode($r->packed, true) : $r->input('q');
        if (! is_array($rows) || ! array_is_list($rows)) {
            $rows = [];
        }
        foreach ($rows as $i => $q) {
            if (is_array($q) && array_is_list($q) && count($q) === 2 && is_string($q[0]) && trim($q[0]) !== '' && mb_strlen($q[0]) <= 1000 && in_array($q[1], ['1', '2'], true)) {
                $rows[$i] = [$q[0], 'صح', 'خطأ', null, null, $q[1]];

                continue;
            }
            if (! is_array($q) || ! array_is_list($q) || count($q) !== 6 || array_filter($q, fn ($v) => ! is_string($v) || trim($v) === '' || mb_strlen($v) > 1000) || ! in_array($q[5], ['1', '2', '3', '4'], true) || count(array_unique(array_map('trim', array_slice($q, 1, 4)))) !== 4) {
                throw ValidationException::withMessages(['q' => 'راجع نص السؤال والخيارات والإجابة في السؤال '.($i + 1)]);
            }
        }
    }
    if (! $rows) {
        throw ValidationException::withMessages(['q' => 'أضف سؤالًا واحدًا على الأقل']);
    }
    $exam = Exam::create(['subject_id' => $subject->id, 'subject' => $subject->name, 'title' => DB::table('exam_names')->where('id', $r->exam_name_id)->value('name'), 'questions' => $rows]);

    return redirect('/admin')->with('notice', 'تم نشر '.$exam->title.' لمادة '.$exam->subject.' بنجاح · عدد الأسئلة '.count($rows));
})->whereIn('step', ['preview']);
