<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Carbon\Carbon;

class StoreAttendanceCorrectionRequest extends FormRequest
{
    /**
     * リクエストを実行できるユーザーか確認する
     *
     * @return bool リクエストを実行できる場合はtrue
     */
    public function authorize(): bool
    {
        return $this->user() !== null
            && in_array($this->user()->role, ['user', 'admin']);
    }

    /**
     * 勤怠修正申請のバリデーションルールを定義する
     *
     * @return array バリデーションルール
     */
    public function rules(): array
    {
        return [
            'new_clock_in' => ['required', 'date_format:H:i'],
            'new_clock_out' => ['required', 'date_format:H:i', 'after:new_clock_in'],

            'new_break_in' => ['nullable', 'array'],
            'new_break_in.*' => ['nullable', 'date_format:H:i', 'required_with:new_break_out.*'],

            'new_break_out' => ['nullable', 'array'],
            'new_break_out.*' => ['nullable', 'date_format:H:i', 'required_with:new_break_in.*'],

            'comment' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * バリデーションエラーメッセージを定義する
     *
     * @return array バリデーションエラーメッセージ
     */
    public function messages(): array
    {
        return [
            'new_clock_in.required' => '出勤時間もしくは退勤時間が不適切な値です。',
            'new_clock_in.date_format' => '出勤時間もしくは退勤時間が不適切な値です。',
            'new_clock_out.required' => '出勤時間もしくは退勤時間が不適切な値です。',
            'new_clock_out.date_format' => '出勤時間もしくは退勤時間が不適切な値です。',
            'new_clock_out.after' => '出勤時間もしくは退勤時間が不適切な値です。',

            'new_break_in.*.date_format' => '休憩時間が不適切な値です。',
            'new_break_out.*.date_format' => '休憩時間もしくは退勤時間が不適切な値です。',

            'comment.required' => '備考を記入してください。',
        ];
    }

    /**
     * 出退勤時間と休憩時間の前後関係を確認する
     *
     * @param Validator $validator バリデーションを実行するValidator
     * @return void
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            // 基本のバリデーションに失敗している場合は終了
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $clockIn = Carbon::createFromFormat('H:i', $this->input('new_clock_in'));
            $clockOut = Carbon::createFromFormat('H:i', $this->input('new_clock_out'));

            // 休憩時間を確認
            foreach ($this->input('new_break_in', []) as $index => $breakIn) {
                $breakOut = $this->input('new_break_out.' . $index);

                // 空欄の休憩行は対象外
                if (!$breakIn && !$breakOut) {
                    continue;
                }

                $start = Carbon::createFromFormat('H:i', $breakIn);
                $end = Carbon::createFromFormat('H:i', $breakOut);

                // 休憩開始時間を確認
                if ($start->lessThan($clockIn) || $start->greaterThan($clockOut)) {
                    $validator->errors()->add(
                        'new_break_in.' . $index,
                        '休憩時間が不適切な値です。'
                    );

                    continue;
                }

                // 休憩終了時間を確認
                if ($end->lessThanOrEqualTo($start) || $end->greaterThan($clockOut)) {
                    $validator->errors()->add(
                        'new_break_out.' . $index,
                        '休憩時間もしくは退勤時間が不適切な値です。'
                    );
                }
            }
        });
    }
}
