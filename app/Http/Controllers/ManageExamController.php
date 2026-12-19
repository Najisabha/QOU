<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Workbook;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageExamController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(session('admin'), 403);
        $search = $request->string('search')->trim()->toString();
        $type = $request->string('type')->trim()->toString();
        $types = Exam::distinct()->orderBy('title')->pluck('title');
        $query = Exam::catalog();
        if ($search !== '') {
            $pattern = "%{$search}%";
            $query->where(function ($query) use ($pattern) {
                $query->where('subject', 'like', $pattern)
                    ->orWhereIn('subject_id', DB::table('subjects')->select('id')->where('code', 'like', $pattern));
            });
        }
        if ($type !== '') {
            $query->where('title', $type);
        }
        $exams = $query->latest('id')->paginate(15)->appends(compact('search', 'type'));

        return view('manage-exams', compact('exams', 'search', 'type', 'types'));
    }

    private function version(Exam $exam): string
    {
        return hash('sha256', serialize([$exam->id, $exam->title, $exam->getRawOriginal('questions')]));
    }

    public function edit(Request $request, int $id)
    {
        abort_unless(session('admin'), 403);
        $exam = Exam::findOrFail($id);
        $bank = $exam->questions;
        $version = $this->version($exam);
        $edit = $request->integer('edit');
        abort_if($edit && !isset($bank[$edit - 1]), 404);
        $question = $bank[$edit - 1] ?? [];
        $search = $request->string('search')->trim()->toString();
        $items = collect($bank)->filter(fn ($q, $i) => $search === '' || mb_stripos($q[0], $search) !== false || (string) ($i + 1) === $search);
        $filter = $request->query('filter');
        if (!in_array($filter, ['binary', 'choice'], true)) {
            $filter = 'all';
        }
        $binary = $items->filter(fn ($q) => $q[3] === null)->count();
        $counts = ['all' => $items->count(), 'choice' => $items->count() - $binary, 'binary' => $binary];
        if ($filter !== 'all') {
            $items = $items->filter(fn ($q) => ($q[3] === null) === ($filter === 'binary'));
        }
        $page = max(1, min($request->integer('page', 1), (int) ceil($items->count() / 15)));
        $rows = new LengthAwarePaginator($items->forPage($page, 15), $items->count(), 15, $page,
            ['path' => $request->url(), 'query' => compact('search', 'filter'), 'fragment' => 'questions']);

        return view('edit-exam', compact('exam', 'version', 'rows', 'edit', 'question', 'search', 'filter', 'counts'));
    }

    public function export(int $id)
    {
        abort_unless(session('admin'), 403);

        return Workbook::export(Exam::findOrFail($id)->questions, "exam-$id.xlsx");
    }

    private function importQuestions(Request $request): array
    {
        $request->validate(['sheet' => 'required|file|extensions:xlsx'], ['*' => 'اختر ملف Excel بصيغة xlsx.']);
        try {
            $result = Workbook::read($request->file('sheet')->getRealPath());
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw ValidationException::withMessages(['sheet' => 'تعذرت قراءة ملف Excel. تحقق من الملف والقالب.']);
        }
        if ($result['issues']) {
            throw ValidationException::withMessages(['sheet' => $result['issues']]);
        }
        if ($result['missing']) {
            throw ValidationException::withMessages(['sheet' => 'راجع الإجابة الصحيحة في '.$result['missing'][0]['source']]);
        }

        return $result['questions'];
    }

    public function save(Request $request, int $id)
    {
        abort_unless(session('admin'), 403);
        $request->validate(['action' => 'required|in:title,delete,remove,add,edit,clear,import']);
        $incoming = $request->input('action') === 'import' ? $this->importQuestions($request) : [];

        return DB::transaction(function () use ($request, $id, $incoming) {
            $exam = Exam::lockForUpdate()->findOrFail($id);
            $url = "/admin/exams/$id";
            if ($request->input('version') !== $this->version($exam)) {
                return redirect($url)->withErrors(['version' => 'تغيّر الامتحان. راجع النسخة الحالية قبل إعادة التعديل.']);
            }
            $action = $request->input('action');
            if ($action === 'clear') {
                $request->validate(['confirm' => 'required|accepted'], ['*' => 'أكد حذف جميع الأسئلة أولًا.']);
                $exam->update(['questions' => []]);

                return redirect($url)->with('notice', 'تم حذف جميع أسئلة هذا الامتحان.');
            }
            if ($action === 'import') {
                $exam->update(['questions' => array_merge($exam->questions, $incoming)]);

                return redirect($url)->with('notice', 'تمت إضافة '.count($incoming).' سؤالًا إلى الامتحان.');
            }
            if ($action === 'delete') {
                if (DB::table('attempts')->where('exam_id', $id)->exists()) {
                    return redirect($url)->withErrors(['exam' => 'لا يمكن حذف امتحان له نتائج مسجلة.']);
                }
                $exam->delete();

                return redirect('/admin/exams')->with('notice', 'تم حذف الامتحان');
            }
            if ($action === 'title') {
                $exam->update($request->validate(['title' => 'required|string|max:255'], ['*' => 'أدخل اسم الامتحان بما لا يتجاوز 255 حرفًا.']));

                return redirect($url)->with('notice', 'تم تعديل اسم الامتحان');
            }
            $bank = $exam->questions;
            $index = count($bank);
            if ($action !== 'add') {
                $request->validate(['number' => 'required|integer|between:1,'.count($bank)]);
                $index = $request->integer('number') - 1;
            }
            if ($action === 'remove') {
                if (count($bank) <= 5) {
                    return back()->withErrors(['number' => 'يتطلب بدء الامتحان خمسة أسئلة على الأقل. أضف سؤالًا قبل الحذف.']);
                }
                array_splice($bank, $index, 1);
            } else {
                $binary = $request->input('type') === 'binary';
                $request->validate([
                    'text' => 'required|string|max:1000',
                    'type' => 'required|in:binary,choice',
                    'answer' => 'required|integer|between:1,'.($binary ? 2 : 4),
                    'reference' => 'nullable|string|max:100',
                    'options' => 'exclude_if:type,binary|required|array|list|size:4',
                    'options.*' => 'exclude_if:type,binary|required|string|max:1000|distinct:strict',
                ], ['*' => 'راجع نص السؤال والخيارات والإجابة الصحيحة. يجب أن تكون الخيارات مختلفة.']);
                $options = $binary ? ['صح', 'خطأ', null, null] : $request->input('options');
                $bank[$index] = [$request->input('text'), ...$options, $request->integer('answer'), $request->input('reference')];
            }
            $exam->update(['questions' => $bank]);
            $page = intdiv(min($index, count($bank) - 1), 15) + 1;

            return redirect("$url?page=$page#questions")->with('notice', 'تم حفظ التغييرات');
        });
    }
}
