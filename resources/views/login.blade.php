<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login &bull; Enterprise Purchase Request System</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-lg border border-slate-200 p-8">
        <div class="mb-6">
            <p class="text-xs uppercase tracking-wider text-indigo-600 font-semibold">Nawakara &bull; TA-PRS</p>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Sign in to Purchase Request</h1>
            <p class="text-sm text-slate-500 mt-1">Masuk sesuai role Anda (Employee, Manager, atau Super Admin).</p>
        </div>

        @if ($errors->any())
            <div class="mb-4 rounded-lg bg-rose-50 border border-rose-200 p-3 text-sm text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="/login" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                <input id="password" name="password" type="password" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <button type="submit"
                class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium text-sm rounded-lg transition">
                Sign In
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-slate-200">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Demo Accounts (password: <code class="text-slate-600">password</code>)</p>
            <div class="grid grid-cols-1 gap-2 text-xs">
                <button type="button" onclick="fillDemo('admin@nawakara.test')"
                    class="flex items-center justify-between px-3 py-2 rounded-lg border border-slate-200 hover:bg-slate-50 text-left">
                    <span class="font-medium text-slate-800">Super Admin</span>
                    <span class="px-2 py-0.5 rounded bg-purple-100 text-purple-800 font-semibold">super_admin</span>
                </button>
                <button type="button" onclick="fillDemo('budi.santoso@nawakara.test')"
                    class="flex items-center justify-between px-3 py-2 rounded-lg border border-slate-200 hover:bg-slate-50 text-left">
                    <span class="font-medium text-slate-800">Budi Santoso</span>
                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-semibold">manager</span>
                </button>
                <button type="button" onclick="fillDemo('rina.wijaya@nawakara.test')"
                    class="flex items-center justify-between px-3 py-2 rounded-lg border border-slate-200 hover:bg-slate-50 text-left">
                    <span class="font-medium text-slate-800">Rina Wijaya</span>
                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold">employee</span>
                </button>
            </div>
        </div>
    </div>

    <script>
        function fillDemo(email) {
            document.getElementById('email').value = email;
            document.getElementById('password').value = 'password';
        }
    </script>
</body>
</html>
