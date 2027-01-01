<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Install — @yield('title', config('app.name', 'Application'))</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-lg">

        {{-- Progress Steps --}}
        <div class="flex items-center justify-center mb-8 space-x-2">
            @php $steps = ['Requirements', 'License', 'Database', 'Setup', 'Done']; @endphp
            @foreach ($steps as $i => $label)
                @php $step = $i + 1; @endphp
                <div class="flex items-center">
                    <div class="flex items-center justify-center w-8 h-8 rounded-full text-sm font-bold
                        {{ ($currentStep ?? 1) > $step ? 'bg-green-500 text-white' :
                           (($currentStep ?? 1) == $step ? 'bg-violet-600 text-white' : 'bg-gray-300 text-gray-600') }}">
                        @if (($currentStep ?? 1) > $step)
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                        @else
                            {{ $step }}
                        @endif
                    </div>
                    @if (!$loop->last)
                        <div class="w-8 h-0.5 {{ ($currentStep ?? 1) > $step ? 'bg-green-500' : 'bg-gray-300' }}"></div>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- Card --}}
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="px-8 py-6 bg-violet-600 text-white">
                <h1 class="text-xl font-bold">@yield('title', 'Installation')</h1>
                <p class="text-violet-200 text-sm mt-1">@yield('subtitle')</p>
            </div>
            <div class="px-8 py-6">
                @yield('content')
            </div>
        </div>

        <p class="text-center text-xs text-gray-400 mt-6">
            License verified by <a href="https://apptrovo.com" class="text-violet-500 hover:underline">AppTrovo</a>
        </p>
    </div>
</body>
</html>
