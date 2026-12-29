<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Http\Requests\LoginRequest;
use App\Http\Responses\LoginResponse;
use App\Http\Responses\LogoutResponse;
use App\Http\Responses\RegisterResponse;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Requests\LoginRequest as FortifyLoginRequest;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // ログイン後のリダイレクト設定
        $this->app->bind(
            LoginResponseContract::class,
            LoginResponse::class
        );

        // ログアウト後のリダイレクト設定
        $this->app->bind(
            LogoutResponseContract::class,
            LogoutResponse::class
        );

        // 新規登録後のリダイレクト設定
        $this->app->bind(
            RegisterResponseContract::class,
            RegisterResponse::class
        );

        // ログインのFormRequest設定
        $this->app->bind(
            FortifyLoginRequest::class,
            LoginRequest::class
        );
    }

    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        // ログイン認証処理
        Fortify::authenticateUsing(function (Request $request) {
            $user = User::where('email', $request->email)->first();

            // ログイン画面に応じてユーザー種別を判定
            $role = $request->routeIs('admin.login.store') ? 'admin' : 'user';

            // ユーザー種別とパスワードを確認
            if (
                $user &&
                $user->role === $role &&
                Hash::check($request->password, $user->password)
            ) {
                return $user;
            }

            return null;
        });

        // ログイン試行回数の制限
        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(
                Str::lower($request->input(Fortify::username())) . '|' . $request->ip()
            );

            return Limit::perMinute(5)->by($throttleKey);
        });

        // 二段階認証の試行回数制限
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        // 一般ユーザーログイン画面
        Fortify::loginView(function () {
            return view('user.user-login');
        });

        // 会員登録画面
        Fortify::registerView(function () {
            return view('user.register');
        });

        // メール認証誘導画面
        Fortify::verifyEmailView(function () {
            return view('auth.verify-email');
        });
    }
}
