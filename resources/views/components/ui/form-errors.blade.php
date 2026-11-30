@props(['names' => ['expected_fingerprint', 'plan', 'investment', 'instrument']])

@foreach ($names as $name)
    @error($name)
        <p role="alert" class="rounded-xl bg-danger-soft px-4 py-3 text-sm font-medium text-danger">{{ $message }}</p>
    @enderror
@endforeach
