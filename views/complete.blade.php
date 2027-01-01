@extends('installer.layout', ['currentStep' => 5])

@section('title', 'Installation Complete!')
@section('subtitle', 'Your application has been installed successfully')

@section('content')
    <div class="text-center py-4">
        <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
            <svg class="w-8 h-8 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
        </div>

        <h2 class="text-lg font-bold text-gray-900 mb-2">You're all set!</h2>
        <p class="text-sm text-gray-600 mb-6">
            Your application is installed and ready to use. For security, remove or protect the
            <code class="bg-gray-100 px-1 rounded">/install</code> route in production.
        </p>

        <div class="bg-gray-50 rounded-lg p-4 text-left mb-6">
            <h4 class="text-xs font-semibold text-gray-500 uppercase mb-2">Post-Installation Checklist</h4>
            <ul class="text-sm text-gray-600 space-y-1">
                <li>1. Remove the installer routes from <code>routes/web.php</code></li>
                <li>2. Configure your mail settings in <code>.env</code></li>
                <li>3. Set up a cron job for <code>php artisan schedule:run</code></li>
                <li>4. Configure your queue worker: <code>php artisan queue:work</code></li>
                <li>5. Set <code>APP_DEBUG=false</code> in production</li>
            </ul>
        </div>

        <a href="{{ url('/') }}"
           class="inline-block px-8 py-3 bg-violet-600 text-white rounded-lg font-medium hover:bg-violet-700 transition">
            Go to Application
        </a>
    </div>
@endsection
