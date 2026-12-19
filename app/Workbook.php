<?php

namespace App;

use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;

class Workbook
{
    const HEAD = ['السؤال', 'الخيار 1', 'الخيار 2', 'الخيار 3', 'الخيار 4', 'رقم الإجابة الصحيحة'];

    public static function download()
    {
        return self::export([
            ['كم يساوي ٢ + ٣؟', 3, 4, 5, 6, 3, 10],
            ['الأسبوع سبعة أيام', 'صح', 'خطأ', null, null, 1, 12],
        ], 'exam.xlsx');
    }

    public static function export(array $questions, string $filename)
    {
        $file = tempnam(sys_get_temp_dir(), 'exam');
        $w = new Writer;
        $w->openToFile($file);
        $w->addRow(Row::fromValues([...self::HEAD, 'رقم صفحة المرجع']));
        foreach ($questions as $question) {
            // Preserve literal text, including leading zeros and equations starting with "=".
            $cells = array_map(fn ($value) => new StringCell((string) $value, null), array_pad($question, 7, null));
            $w->addRow(new Row($cells));
        }
        $w->close();

        return response()->download($file, $filename, ['Cache-Control' => 'private, no-store'])->deleteFileAfterSend();
    }

    public static function read($file): array
    {
        $zip = new \ZipArchive;
        if ($zip->open($file) !== true) {
            throw new \RuntimeException;
        }
        $size = 0;
        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $size += $zip->statIndex($i)['size'];
                if ($size > 512 * 1024 * 1024) {
                    throw new \RuntimeException;
                }
            }
        } finally {
            $zip->close();
        }
        $options = new Options;
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true;
        $reader = new Reader($options);
        $reader->open($file);
        $questions = [];
        $missing = [];
        $issues = [];
        $counts = ['binary' => 0, 'choice' => 0];
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $name = trim($sheet->getName());
                $type = null;
                $pending = null;
                foreach ($sheet->getRowIterator() as $line => $row) {

                    $a = array_map(fn ($v) => trim((string) $v), $row->toArray());
                    if (! array_filter($a, 'strlen')) {
                        continue;
                    }
                    [$first,$second,$third,$fourth,$key] = array_pad($a, 5, '');
                    $source = $name.' · الصف '.$line;
                    $questionLine = $line;
                    $optionLine = $line;
                    if (! $type) {
                        if (array_slice($a, 0, 6) === self::HEAD) {
                            $type = 'standard';

                            continue;
                        }
                        if (in_array($second, ['السوال', 'السؤال']) && in_array($third, ['الإجابة', 'الاجابة'])) {
                            $type = 'binary';

                            continue;
                        }
                        if (str_contains($name, 'دائرة') || str_contains($name, 'دائره') || in_array($key, ['أ', 'ا', 'ب', 'ج', 'د'])) {
                            $type = 'pair';
                        } else {
                            self::invalid($source, 'تنسيق الورقة غير معروف');
                        }
                    }
                    if ($type === 'pair') {
                        $isOptions = $second !== '' || $third !== '' || $fourth !== '';
                        if ($pending && (! $isOptions || $line !== $pending[2] + 1)) {
                            self::missingOptions($issues, $name, $pending);
                            $pending = null;
                        }
                        if (! $isOptions) {
                            $pending = [$first, $key, $line];

                            continue;
                        }
                        if (! $pending) {
                            $issues[] = "$name · الخلايا A{$line}:D$line — خيارات بدون سؤال. أضف السؤال قبل صف الخيارات.";

                            continue;
                        }
                        [$text,$letter,$questionLine] = $pending;
                        $pending = null;
                        $answer = ['أ' => 1, 'ا' => 1, 'ب' => 2, 'ج' => 3, 'د' => 4, '1' => 1, '2' => 2, '3' => 3, '4' => 4][$letter] ?? null;
                        $q = [$text, $first, $second, $third, $fourth, $answer, $key === '' ? null : $key];
                    } elseif ($type === 'binary') {
                        $q = [$second, 'صح', 'خطأ', null, null, match ($third) {
                            'صح','صحيح' => 1,'خطأ','خطا','خاطئ' => 2,default => null
                        }, $fourth === '' ? null : $fourth];
                    } else {
                        $q = array_slice(array_pad($a, 6, ''), 0, 6);
                        $q[6] = ($a[6] ?? '') === '' ? null : $a[6];
                        if (! in_array($q[5], ['1', '2', '3', '4'], true)) {
                            $q[5] = null;
                        }
                    }
                    if ($type === 'standard' && $q[1] === 'صح' && $q[2] === 'خطأ' && $q[3] === '' && $q[4] === '') {
                        $q[3] = $q[4] = null;
                        if (!in_array($q[5], ['1', '2'], true)) {
                            $q[5] = null;
                        }
                    }
                    $binary = $q[3] === null;
                    $options = array_slice($q, 1, $binary ? 2 : 4);
                    $questionCell = ($type === 'binary' ? 'B' : 'A').$questionLine;
                    $answerCell = match ($type) {
                        'binary' => 'C','standard' => 'F',default => 'E'
                    }.$questionLine;
                    $source = "$name · السؤال في الخلية $questionCell · الإجابة في الخلية $answerCell";
                    if ($q[0] === '') {
                        $reason = $type === 'binary' ? 'بيانات بدون نص سؤال' : 'خيارات بدون سؤال';
                        $issues[] = "$name · الخلية $questionCell — $reason";
                    }
                    $seen = [];
                    foreach ($options as $i => $value) {
                        $cell = chr(($type === 'pair' ? 65 : 66) + $i).$optionLine;
                        if ($value === '') {
                            $issues[] = "$name · الخلية $cell — خيار ناقص للسؤال في $questionCell";
                        } elseif (isset($seen[$value])) {
                            $issues[] = "$name · الخلية $cell — خيار مكرر مع ".$seen[$value];
                        } else {
                            $seen[$value] = $cell;
                        }
                    }
                    if (! $q[5]) {
                        $missing[] = ['index' => count($questions), 'source' => $source, 'cell' => $answerCell, 'text' => $q[0], 'options' => $options, 'page' => $q[6]];
                    }
                    $questions[] = $q;
                    $counts[$binary ? 'binary' : 'choice']++;
                }
                if ($pending) {
                    self::missingOptions($issues, $name, $pending);
                }
            }
        } finally {
            $reader->close();
        }
        if (! $questions && ! $issues) {
            self::invalid('الملف', 'لا توجد أسئلة');
        }

        return compact('questions', 'missing', 'counts', 'issues');
    }

    private static function missingOptions(array &$issues, string $name, array $pending): void
    {
        [$text,$answer,$line] = $pending;
        $next = $line + 1;
        $issues[] = "$name · السؤال في A$line — صف الخيارات مفقود، متوقع في A{$next}:D$next";
        if ($answer === '') {
            $issues[] = "$name · الخلية E$line — لم تُدرج إجابة للسؤال في A$line";
        }
    }

    private static function invalid($source, $reason): never
    {
        throw ValidationException::withMessages(['sheet' => "$source — $reason"]);
    }
}
