<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>Tenant Registration | RentEase Account</title>
    @vite(['resources/css/auth.css', 'resources/css/theme.css', 'resources/js/auth.js'])
</head>

<body data-show-invitation-modal="{{ $showInvitationModal ? 'true' : 'false' }}">
    @include('components.flash-alerts')
    @include('components.loading-screen')
    <main class="auth-shell auth-login-shell auth-register-shell">
        <div class="auth-content auth-login-content auth-register-content">
            <div class="auth-login-card auth-register-card">
                <section class="auth-login-brand-panel" aria-label="Nadine Apartment Rentals">
                    <a class="auth-login-brand" href="{{ route('home') }}">
                        <img src="{{ asset('nadine-logo.svg') }}" alt="Nadine Apartment Rentals">
                    </a>
                    <div class="auth-login-brand-copy">
                        <p class="auth-login-eyebrow">WELCOME TO NADINE</p>
                        <h1>Make yourself at home.</h1>
                        <p>Create your tenant account to manage your stay, payments, and support in one place.</p>
                    </div>
                    <p class="auth-login-brand-footer">A simpler way to manage your stay.</p>
                </section>

                <section class="auth-login-form-panel auth-register-form-panel" aria-labelledby="tenant-register-title">
                    <div class="auth-login-panel-head">
                        <span class="auth-login-panel-label">TENANT PORTAL</span>
                        <button class="theme-toggle" type="button" data-theme-toggle aria-pressed="false"
                            aria-label="Switch to dark mode"><i class="bi bi-moon-stars-fill" aria-hidden="true"></i></button>
                    </div>
                    <div class="auth-login-form-content auth-register-form-content">
                        <p class="auth-login-eyebrow">CREATE ACCOUNT</p>
                        <h2 id="tenant-register-title">Tenant registration</h2>
                        <p class="auth-login-description">Fill out the form below to create your RentEase account and tenant profile.</p>
                    <form class="auth-register-form" method="POST" action="{{ route('register.store') }}" enctype="multipart/form-data">
                        @csrf
                        <fieldset @disabled(! $invitationVerified)>
                        <div class="row g-3 registration-form">
                            <div class="col-md-6"><label class="form-label" for="name">Full name</label><input
                                    class="form-control @error('name') is-invalid @enderror" id="name"
                                name="name" value="{{ old('name', $inquiry?->name ?? '') }}" required maxlength="50">
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6"><label class="form-label" for="username">Login email</label><input
                                    class="form-control @error('username') is-invalid @enderror" id="username"
                                    name="username" type="email" placeholder="you@example.com"
                                    value="{{ old('username', $inquiry?->email ?? '') }}" required maxlength="50" autocomplete="username">
                                @error('username')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6"><label class="form-label" for="email">Confirm email</label><input
                                    class="form-control @error('email') is-invalid @enderror" id="email"
                                    name="email" type="email" placeholder="Repeat your login email"
                                    value="{{ old('email', $inquiry?->email ?? '') }}" required maxlength="50">
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6"><label class="form-label" for="phone">Phone number</label><input
                                    class="form-control @error('phone') is-invalid @enderror" id="phone"
                                    name="phone" value="{{ old('phone', $inquiry?->phone ?? '') }}" required maxlength="50">
                                @error('phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4"><label class="form-label" for="age">Age</label><input
                                    class="form-control @error('age') is-invalid @enderror" id="age"
                                    name="age" type="number" min="18" max="100"
                                    value="{{ old('age') }}" required>
                                @error('age')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4"><label class="form-label" for="gender">Gender</label><select
                                    class="form-select @error('gender') is-invalid @enderror" id="gender"
                                    name="gender" required>
                                    <option value="">Choose...</option>
                                    <option value="Male" @selected(old('gender') === 'Male')>Male</option>
                                    <option value="Female" @selected(old('gender') === 'Female')>Female</option>
                                </select>
                                @error('gender')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4"><label class="form-label" for="move_in_date">Move-in
                                    date</label><input class="form-control @error('move_in_date') is-invalid @enderror"
                                    id="move_in_date" name="move_in_date" type="date"
                                    value="{{ old('move_in_date') }}" required>
                                @error('move_in_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12"><label class="form-label" for="image">Profile photo <span
                                        class="text-muted">(optional)</span></label><input
                                    class="form-control @error('image') is-invalid @enderror" id="image"
                                    name="image" type="file" accept="image/jpeg,image/png,image/webp">
                                @error('image')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12"><label class="form-label" for="address">Current
                                    address</label><input class="form-control @error('address') is-invalid @enderror"
                                    id="address" name="address" value="{{ old('address') }}" required
                                    maxlength="70">
                                @error('address')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12"><label class="form-label" for="room_id">Preferred
                                    room</label><select class="form-select @error('room_id') is-invalid @enderror"
                                    id="room_id" name="room_id" required>
                                    <option value="" data-room-placeholder>Choose your gender first...</option>
                                    @foreach ($rooms as $room)
                                        @php
                                            $roomGenderValue = strtolower(trim((string) $room->gender_allowed));
                                            $roomGenderData = in_array($roomGenderValue, ['', 'any', 'all', 'all residents'], true)
                                                ? ''
                                                : $roomGenderValue;
                                        @endphp
                                        <option value="{{ $room->room_id }}"
                                            data-room-gender="{{ $roomGenderData }}"
                                            @selected((string) old('room_id') === (string) $room->room_id)>Room
                                            {{ $room->room_number }} · {{ in_array($roomGenderValue, ['', 'any', 'all', 'all residents'], true) ? 'All genders' : $room->gender_allowed }} ·
                                            ₱{{ number_format($room->rent_price, 2) }}/month</option>
                                    @endforeach
                                </select>
                                @error('room_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6"><label class="form-label" for="password">Password</label><input
                                    class="form-control @error('password') is-invalid @enderror" id="password"
                                    name="password" type="password" required minlength="8"
                                    autocomplete="new-password">
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6"><label class="form-label" for="password_confirmation">Confirm
                                    password</label><input class="form-control" id="password_confirmation"
                                    name="password_confirmation" type="password" required minlength="8"
                                    autocomplete="new-password"></div>
                        </div>
                        <div class="auth-note mt-4 reminder"><i class="bi bi-shield-check me-2"
                                aria-hidden="true"></i>Your
                            information is used to create your tenant profile and account.</div>
                        </fieldset>
                        <button class="btn btn-primary auth-login-submit mt-4" type="submit" @disabled(! $invitationVerified)>Create tenant account <i
                            class="bi bi-arrow-right ms-2" aria-hidden="true"></i></button>
                    </form>
                            <p class="auth-login-switch">Already registered? <a class="link-green"
                        href="{{ route('login') }}">Log in</a></p>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </main>
    <div class="modal fade" id="invitationCodeModal" tabindex="-1" aria-labelledby="invitationCodeModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form method="POST" action="{{ route('register.invitation.verify') }}">
            @csrf
            <div class="modal-header"><div><span class="eyebrow">INVITATION REQUIRED</span><h2 class="modal-title fs-4" id="invitationCodeModalLabel">Enter your invitation code</h2></div></div>
            <div class="modal-body"><p class="text-muted">Enter the 8-digit code sent to your email to unlock tenant registration.</p><label class="form-label" for="invitation_code">Invitation code</label><input class="form-control @error('invitation_code') is-invalid @enderror" id="invitation_code" name="invitation_code" type="text" inputmode="numeric" pattern="[0-9]{8}" maxlength="8" autocomplete="one-time-code" required autofocus value="{{ old('invitation_code') }}">@error('invitation_code')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="modal-footer"><a class="btn btn-light" href="{{ route('home') }}#inquiry">Back to home</a><button class="btn btn-primary" type="submit">Verify code</button></div>
        </form></div></div>
    </div>
</body>

</html>
