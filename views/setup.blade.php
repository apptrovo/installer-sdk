@extends('installer.layout', ['currentStep' => 4])

@section('title', 'Application Setup')
@section('subtitle', 'Configure your application and create the admin account')

@section('content')
    <form action="{{ route('install.install') }}" method="POST">
        @csrf

        <div class="mb-6">
            <h3 class="text-sm font-semibold text-gray-700 mb-3">Application Settings</h3>

            <div class="mb-3">
                <label class="block text-sm font-medium text-gray-700 mb-1">Application Name</label>
                <input type="text" name="app_name" value="{{ old('app_name', 'My Application') }}"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-violet-500" required>
            </div>

            <div class="mb-3">
                <label class="block text-sm font-medium text-gray-700 mb-1">Application URL</label>
                <input type="url" name="app_url" value="{{ old('app_url', url('/')) }}"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-violet-500" required>
            </div>
        </div>

        <div class="mb-6">
            <h3 class="text-sm font-semibold text-gray-700 mb-3">Admin Account</h3>

            <div class="mb-3">
                <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                <input type="text" name="admin_name" value="{{ old('admin_name') }}" placeholder="John Doe"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-violet-500" required>
            </div>

            <div class="mb-3">
                <label class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                <input type="email" name="admin_email" value="{{ old('admin_email') }}" placeholder="admin@example.com"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-violet-500" required>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                    <input type="password" name="admin_pass"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-violet-500" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
                    <input type="password" name="admin_pass_confirmation"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-violet-500" required>
                </div>
            </div>
        </div>

        {{-- License info badge --}}
        <div class="bg-violet-50 border border-violet-200 rounded-lg p-3 mb-6">
            <p class="text-sm text-violet-700">
                <strong>License:</strong> {{ session('install_license_type', 'Regular') }} —
                Licensed to: {{ session('install_licensed_to', 'N/A') }}
            </p>
        </div>

        @error('install')
            <div class="mb-4 bg-red-50 text-red-700 text-sm rounded-lg p-3">{{ $message }}</div>
        @enderror

        <div class="flex justify-between">
            <a href="{{ route('install.database') }}"
               class="px-4 py-2 text-gray-600 hover:text-gray-800 text-sm font-medium">
                &larr; Back
            </a>
            <button type="submit"
                    class="px-6 py-2 bg-violet-600 text-white rounded-lg font-medium hover:bg-violet-700 transition"
                    onclick="this.disabled=true; this.innerText='Installing...'; this.form.submit();">
                Install Now
            </button>
        </div>
    </form>
@endsection
