@extends('installer.layout', ['currentStep' => 1])

@section('title', 'Server Requirements')
@section('subtitle', 'Checking your server meets the minimum requirements')

@section('content')
    <div class="space-y-4">
        <div>
            <h3 class="text-sm font-semibold text-gray-700 mb-2">PHP Extensions</h3>
            @foreach ($checks as $label => $passed)
                <div class="flex items-center justify-between py-1.5 border-b border-gray-100">
                    <span class="text-sm text-gray-600">{{ $label }}</span>
                    @if ($passed)
                        <span class="text-green-500 text-sm font-medium">Pass</span>
                    @else
                        <span class="text-red-500 text-sm font-medium">Fail</span>
                    @endif
                </div>
            @endforeach
        </div>

        <div>
            <h3 class="text-sm font-semibold text-gray-700 mb-2">Directory Permissions</h3>
            @foreach ($folders as $folder => $writable)
                <div class="flex items-center justify-between py-1.5 border-b border-gray-100">
                    <span class="text-sm text-gray-600 font-mono">{{ $folder }}</span>
                    @if ($writable)
                        <span class="text-green-500 text-sm font-medium">Writable</span>
                    @else
                        <span class="text-red-500 text-sm font-medium">Not Writable</span>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <div class="mt-6 flex justify-end">
        @if ($allPassed)
            <a href="{{ route('install.license') }}"
               class="px-6 py-2 bg-violet-600 text-white rounded-lg font-medium hover:bg-violet-700 transition">
                Next: License
            </a>
        @else
            <p class="text-red-600 text-sm">Please fix the issues above before continuing.</p>
        @endif
    </div>
@endsection
