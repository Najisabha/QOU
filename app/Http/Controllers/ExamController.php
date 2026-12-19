<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ExamController extends Controller
{
    private function totals(int $available): array
    {
        return array_filter(range(5, 50, 5), fn ($size) => $size <= $available);
    }

    private function groups(Exam $exam): array
    {
        $groups = ['binary' => [], 'choice' => []];
        foreach ($exam->questions as $i => $q) {
            $groups[$q[3] === null ? 'binary' : 'choice'][] = $i;
        }

        return $groups;
    }

    public function setup(Exam $exam)
    {
        $counts = array_map('count', $this->groups($exam));
        $totals = $this->totals(array_sum($counts));
        $active = session("quiz.$exam->id");

        return view('setup', compact('counts', 'exam', 'active', 'totals'));
    }

    public function start(Request $r, Exam $exam)
    {
        $groups = $this->groups($exam);
        $r->validate(['total' => ['required', 'integer', Rule::in($this->totals(array_sum(array_map('count', $groups))))],
            'binary' => 'required|integer|min:0|max:'.count($groups['binary']),
            'choice' => 'required|integer|min:0|max:'.count($groups['choice']),
            'hours' => 'required|integer|between:0,2', 'minutes' => 'required|integer|between:0,59'], ['*' => 'تحقق من عدد الأسئلة المتاحة والساعات والدقائق']);
        if ((int) $r->total !== $r->binary + $r->choice) {
            throw ValidationException::withMessages(['total' => 'يجب أن يساوي مجموع أسئلة صح وخطأ وضع دائرة العدد الإجمالي.']);
        }
        $duration = $r->hours * 60 + $r->minutes;
        if ($duration < 1 || $duration > 120) {
            throw ValidationException::withMessages(['hours' => 'اختر مدة بين دقيقة وساعتين']);
        }
        $indices = [];
        foreach ($groups as $type => $pool) {
            if (count($pool) > $r->$type) {
                shuffle($pool);
            }
            $indices = array_merge($indices, array_slice($pool, 0, (int) $r->$type));
        }
        if (! $indices) {
            throw ValidationException::withMessages(['choice' => 'اختر سؤالًا واحدًا على الأقل']);
        }
        $key = "quiz.$exam->id";
        if (! session()->has($key)) {
            session([$key => ['indices' => $indices, 'snapshot' => $this->selected($exam, ['indices' => $indices]), 'deadline' => now()->timestamp + $duration * 60, 'answers' => [], 'token' => Str::random(32)]]);
        }

        return redirect("/exam/$exam->id/take");
    }

    private function selected(Exam $exam, array $run): array
    {
        if (isset($run['snapshot'])) {
            return $run['snapshot'];
        }
        $bank = $exam->questions;

        return array_map(fn ($i) => $bank[$i], $run['indices']);
    }

    public function take(Exam $exam)
    {
        $run = session("quiz.$exam->id");
        if (! $run) {
            return redirect("/exam/$exam->id");
        }
        $questions = $this->selected($exam, $run);
        $answers = $run['answers'];

        return response()->view('exam', compact('exam', 'questions', 'run', 'answers'))->header('Cache-Control', 'no-store');
    }

    private function process(Request $r, Exam $exam, bool $final)
    {
        $key = "quiz.$exam->id";
        $run = session($key);
        if (! $run || $run['token'] !== $r->run) {
            return $final ? redirect("/exam/$exam->id")->with('notice', 'هذه المحاولة غير نشطة') : response()->json([], 409);
        }
        $questions = $this->selected($exam, $run);
        $total = count($questions);
        $remaining = $run['deadline'] - now()->timestamp;
        if ($remaining > 0) {
            $input = $r->has('packed') ? json_decode($r->packed, true) : $r->input('answers', []);
            abort_unless(is_array($input), 422);
            foreach ($input as $i => $value) {
                if ($value === null) {
                    continue;
                }
                abort_unless(isset($questions[$i]) && in_array($value, $questions[$i][3] === null ? [1, 2, '1', '2'] : [1, 2, 3, 4, '1', '2', '3', '4'], true), 422);
                $run['answers'][$i] = (int) $value;
            }
        }
        if (! $final) {
            session([$key => $run]);

            return response()->json(['remaining' => max(0, $remaining)]);
        }
        $score = 0;
        $answers = $run['answers'];
        foreach ($questions as $i => $q) {
            if (($answers[$i] ?? null) == $q[5]) {
                $score++;
            }
        }
        if ($r->user()) {
            DB::table('attempts')->insert(['user_id' => $r->user()->id, 'exam_id' => $exam->id, 'score' => $score, 'total' => $total]);
        }
        session()->forget($key);

        return view('exam', compact('exam', 'questions', 'answers', 'score', 'remaining'));
    }

    public function save(Request $r, Exam $exam)
    {
        return $this->process($r, $exam, false);
    }

    public function submit(Request $r, Exam $exam)
    {
        return $this->process($r, $exam, true);
    }
}
