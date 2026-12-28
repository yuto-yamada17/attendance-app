<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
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
     * ユーザー登録のバリデーションルールを定義する
     *
     * @return array バリデーションルール
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed',
        ];
    }

    /**
     * ユーザー登録のバリデーションエラーメッセージを定義する
     *
     * @return array バリデーションエラーメッセージ
     */
    public function messages(): array
    {
        return [
            'name.required' => 'お名前を入力してください',
            'email.required' => 'メールアドレスを入力してください',
            'email.email' => 'メールアドレスはメール形式で入力してください',
            'password.required' => 'パスワードを入力してください',
            'password.min' => 'パスワードは8文字以上で入力してください',
            'password.confirmed' => 'パスワードと一致しません',
        ];
    }
}
