@extends('installer.layout', ['currentStep' => 2])

@section('title', 'License Verification')
@section('subtitle', 'Enter your AppTrovo purchase license key')

@section('content')
    <form action="{{ route('install.verifyLicense') }}" method="POST">
        @csrf

        <div class="mb-4">
            <label for="license_key" class="block text-sm font-medium text-gray-700 mb-1">License Key</label>
            <input type="text" name="license_key" id="license_key"
                   value="{{ old('license_key') }}"
                   placeholder="e.g., 550e8400-e29b-41d4-a716-446655440000"
                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-violet-500 focus:border-violet-500 text-sm font-mono"
                   required>
            @error('license_key')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="bg-gray-50 rounded-lg p-4 mb-6">
            <h4 class="text-xs font-semibold text-gray-500 uppercase mb-2">Where to find your license key</h4>
            <ol class="text-sm text-gray-600 space-y-1 list-decimal list-inside">
                <li>Log in to your <a href="https://apptrovo.com" class="text-violet-600 hover:underline" target="_blank">AppTrovo</a> account</li>
                <li>Go to <strong>Dashboard</strong> &rarr; <strong>Purchases</strong></li>
                <li>Click on the product &rarr; <strong>License Key</strong></li>
            </ol>
        </div>

        <div class="flex justify-between">
            <a href="{{ route('install.requirements') }}"
               class="px-4 py-2 text-gray-600 hover:text-gray-800 text-sm font-medium">
                &larr; Back
            </a>
            <button type="submit"
                    class="px-6 py-2 bg-violet-600 text-white rounded-lg font-medium hover:bg-violet-700 transition">
                Verify License
            </button>
        </div>
    </form>
@endsection
