@extends('layouts.app')

@section('title', 'Jauns pieteikums')

@section('content')
<div class="card">
    <h1>Jauns pieteikums</h1>

    {{-- Lauki user_id un status formā apzināti NAV – tos nosaka serveris (OWASP A01/A08). --}}
    <form method="POST" action="{{ route('tickets.store') }}" novalidate>
        @csrf

        <div class="grid-2">
            <div>
                <label for="email">Kontakta e-pasts</label>
                <input id="email" name="email" type="email" value="{{ old('email', $defaultEmail) }}" maxlength="255" required>
                @error('email') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="phone">Tālrunis</label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" maxlength="20" placeholder="+371 20000000" required>
                @error('phone') <p class="error">{{ $message }}</p> @enderror
            </div>
        </div>

        <label for="subject">Temats</label>
        <input id="subject" name="subject" type="text" value="{{ old('subject') }}" maxlength="120" required>
        @error('subject') <p class="error">{{ $message }}</p> @enderror

        <div class="grid-2">
            <div>
                <label for="category">Kategorija</label>
                <select id="category" name="category" required>
                    <option value="">— izvēlieties —</option>
                    @foreach (\App\Models\Ticket::CATEGORIES as $value => $label)
                        <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('category') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <span class="label">Prioritāte</span>
                <div class="radio-group">
                    @foreach (\App\Models\Ticket::PRIORITIES as $value => $label)
                        <label class="radio">
                            <input type="radio" name="priority" value="{{ $value }}" @checked(old('priority', 'videja') === $value)>
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                @error('priority') <p class="error">{{ $message }}</p> @enderror
            </div>
        </div>

        <label for="message">Ziņojums</label>
        <textarea id="message" name="message" rows="8" maxlength="5000" required>{{ old('message') }}</textarea>
        <small>10–5000 simboli.</small>
        @error('message') <p class="error">{{ $message }}</p> @enderror

        <button type="submit" class="btn">Iesniegt pieteikumu</button>
    </form>
</div>
@endsection
