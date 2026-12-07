<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - DW Mochi</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-dw-mochi.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-[#f7f7f7] flex items-center justify-center min-h-screen px-4">

    <!-- Card Container -->
    <div class="bg-white p-8 rounded-xl shadow-[0_2px_15px_-3px_rgba(0,0,0,0.07),0_10px_20px_-2px_rgba(0,0,0,0.04)] w-full max-w-[340px]">
        
        <!-- Logo & Header -->
        <div class="flex flex-col items-center text-center mb-6">
            <img src="{{ asset('images/logo-dw-mochi.png') }}"
                 alt="Logo DW Mochi"
                 class="w-20 h-20 object-contain mb-3">
            <p class="text-[#c28455] text-[11px] font-medium leading-relaxed text-center">
                Sistem Informasi Manajemen Operasional UMKM DW Mochi
            </p>
        </div>

        <!-- Menampilkan Pesan Error / Success -->
        @if(session('error'))
            <div class="bg-red-50 border border-red-200 text-red-600 px-3 py-2 rounded-lg mb-4 text-xs">
                {{ session('error') }}
            </div>
        @endif
        
        @if(session('success'))
            <div class="bg-green-50 border border-green-200 text-green-600 px-3 py-2 rounded-lg mb-4 text-xs">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-600 px-3 py-2 rounded-lg mb-4 text-xs">
                {{ $errors->first() }}
            </div>
        @endif

        <!-- Form Login -->
        <form action="{{ route('login.process') }}" method="POST" class="space-y-4">
            @csrf
            
            <div>
                <label for="username" class="block text-[11px] font-semibold text-[#0f2137] mb-1.5">Username</label>
                <input type="text" name="username" id="username" value="{{ old('username') }}" required autofocus
                    class="w-full px-3 py-2 border border-gray-200 rounded-lg text-xs focus:outline-none focus:border-[#0f2137] focus:ring-1 focus:ring-[#0f2137] transition"
                    placeholder="Masukkan username">
            </div>

            <div>
                <label for="password" class="block text-[11px] font-semibold text-[#0f2137] mb-1.5">Password</label>
                <input type="password" name="password" id="password" required
                    class="w-full px-3 py-2 border border-gray-200 rounded-lg text-xs focus:outline-none focus:border-[#0f2137] focus:ring-1 focus:ring-[#0f2137] transition"
                    placeholder="Masukkan password">
            </div>

            <div class="pt-2">
                <button type="submit" 
                    class="w-full bg-[#0f2137] text-white font-medium text-xs py-2.5 rounded-lg hover:bg-[#183252] transition duration-200 shadow-sm cursor-pointer">
                    Masuk
                </button>
            </div>
        </form>

    </div>

</body>
</html>