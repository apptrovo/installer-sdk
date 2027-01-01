@extends('installer.layout', ['currentStep' => 3])

@section('title', 'Database Configuration')
@section('subtitle', 'Enter your MySQL database credentials')

@section('content')
    <form action="{{ route('install.saveDatabase') }}" method="POST">
        @csrf

        <div class="grid grid-cols-2 gap-4 mb-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Host</label>
                <input type="text" name="db_host" value="{{ old('db_host', '127.0.0.1') }}"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-violet-500" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Port</label>
                <input type="number" name="db_port" value="{{ old('db_port', '3306') }}"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-violet-500" required>
            </div>
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-1">Database Name</label>
            <input type="text" name="db_name" value="{{ old('db_name') }}" placeholder="my_app_db"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-violet-500" required>
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-1">Username</label>
            <input type="text" name="db_user" value="{{ old('db_user', 'root') }}"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-violet-500" required>
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
            <input type="password" name="db_password" value="{{ old('db_password') }}"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-violet-500">
        </div>

        @error('db_host')
            <div class="mb-4 bg-red-50 text-red-700 text-sm rounded-lg p-3">{{ $message }}</div>
        @enderror

        <div class="flex justify-between mt-6">
            <a href="{{ route('install.license') }}"
               class="px-4 py-2 text-gray-600 hover:text-gray-800 text-sm font-medium">
                &larr; Back
            </a>
            <button type="submit"
                    class="px-6 py-2 bg-violet-600 text-white rounded-lg font-medium hover:bg-violet-700 transition">
                Test &amp; Continue
            </button>
        </div>
    </form>
@endsection
