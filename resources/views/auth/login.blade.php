<x-guest-layout>
    <div class="text-center">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-900 text-lg font-semibold text-white shadow-lg shadow-slate-900/20">
            XD
        </div>

        <h2 class="mt-5 text-2xl font-semibold tracking-tight text-slate-900">
            翔达企业有限公司
        </h2>
        <p class="mt-2 text-sm text-slate-500">
            企业管理系统登录
        </p>
    </div>

    <x-auth-session-status class="mt-6" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-5">
        @csrf

        <div>
            <x-input-label for="email" value="邮箱" />
            <x-text-input
                id="email"
                class="mt-1 block w-full rounded-xl border-slate-200 bg-slate-50/80 px-4 py-3 text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-sky-500 focus:bg-white focus:ring-sky-500"
                type="email"
                name="email"
                :value="old('email')"
                placeholder="请输入邮箱账号"
                required
                autofocus
                autocomplete="username"
            />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" value="密码" />
            <x-text-input
                id="password"
                class="mt-1 block w-full rounded-xl border-slate-200 bg-slate-50/80 px-4 py-3 text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-sky-500 focus:bg-white focus:ring-sky-500"
                type="password"
                name="password"
                placeholder="请输入密码"
                required
                autocomplete="current-password"
            />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between gap-4">
            <label for="remember_me" class="inline-flex items-center text-sm text-slate-600">
                <input
                    id="remember_me"
                    type="checkbox"
                    class="rounded border-slate-300 text-sky-600 shadow-sm focus:ring-sky-500"
                    name="remember"
                >
                <span class="ms-2">记住我</span>
            </label>
            @if (Route::has('password.request'))
                <a class="text-sm font-medium text-sky-700 hover:text-sky-900" href="{{ route('password.request') }}">
                    忘记密码？
                </a>
            @endif
        </div>

        <x-primary-button class="inline-flex w-full justify-center rounded-xl bg-slate-900 px-4 py-3 text-sm font-semibold uppercase tracking-[0.2em] text-white shadow-lg shadow-slate-900/20 transition hover:bg-slate-800 focus:ring-2 focus:ring-slate-400 focus:ring-offset-2">
            登录系统
        </x-primary-button>
    </form>
</x-guest-layout>
