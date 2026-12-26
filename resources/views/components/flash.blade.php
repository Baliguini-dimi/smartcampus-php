@if ($message = session('success') ?? session('status'))
    <p role="status" class="mb-5 border-l-4 border-good bg-mist px-4 py-3">{{ $message === 'password-updated' ? 'Mot de passe changé.' : $message }}</p>
@endif
@if ($errors->any())
    <div role="alert" class="mb-5 border-l-4 border-bad bg-mist px-4 py-3">
        @foreach (array_unique($errors->all()) as $error)<p>{{ $error }}</p>@endforeach
    </div>
@endif
