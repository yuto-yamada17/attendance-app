<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AdminLoginRequest extends FormRequest
{
    /**
     * リクエストを実行できるユーザーか確認する
     *
     * @return bool リクエストを実行できる場合はtrue
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 管理者ログインのバリデーションルールを定義する
     *
     * @return array バリデーションルール
     */
    public function rules(): array
    {
        return [
            'email' => 'required|string|email|max:255',
            'password' => 'required|string',
        ];
    }

    /**
     * 管理者ログインのバリデーションエラーメッセージを定義する
     *
     * @return array バリデーションエラーメッセージ
     */
    public function messages(): array
    {
        return [
            'email.required' => 'メールアドレスを入力してください',
            'password.required' => 'パスワードを入力してください',
        ];
    }
}
