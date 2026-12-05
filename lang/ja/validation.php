<?php

return [

    // バリデーションメッセージ
    'required' => ':attributeは必須項目です。',
    'string' => ':attributeは文字列で入力してください。',
    'email' => ':attributeは正しいメールアドレスを入力してください。',
    'max' => [
        'string' => ':attributeは:max文字以内で入力してください。',
        'numeric' => ':attributeは:max以下で入力してください。',
    ],
    'min' => [
        'string' => ':attributeは:min文字以上で入力してください。',
        'numeric' => ':attributeは:min以上で入力してください。',
    ],
    'numeric' => ':attributeは数値で入力してください。',
    'integer' => ':attributeは整数で入力してください。',
    'date' => ':attributeは正しい日付を入力してください。',
    'after_or_equal' => ':attributeは:date以降の日付を指定してください。',
    'before_or_equal' => ':attributeは:date以前の日付を指定してください。',
    'in' => '選択された:attributeは無効です。',
    'unique' => 'この:attributeは既に使用されています。',
    'confirmed' => ':attributeが一致しません。',
    'regex' => ':attributeの形式が正しくありません。',

    // 項目名
    'attributes' => [
        'name' => '氏名',
        'email' => 'メールアドレス',
        'password' => 'パスワード',
        'date' => '日付',
        'clock_in' => '出勤時間',
        'clock_out' => '退勤時間',
        'break_start' => '休憩開始時間',
        'break_end' => '休憩終了時間',
        'reason' => '申請理由',
    ],

];
