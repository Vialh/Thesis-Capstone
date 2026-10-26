<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $loginRole === 'admin' ? 'Admin' : 'Employee' }} sign in | Camayo Magic Touch</title>
    @include('partials.theme')
    <link rel="stylesheet" href="{{ asset('css/login.css') }}?v={{ filemtime(public_path('css/login.css')) }}">
</head>
<body class="login-page">
    <main class="login-layout">
        <section class="login-art" aria-label="Camayo Magic Touch Printing Services">
            <div class="studio-brand"><span class="brand-mark" aria-hidden="true">cm<span>t</span></span><span class="brand-name">Camayo Magic Touch<small>PRINTING SERVICES</small></span></div>
            <div class="print-gallery" role="region" aria-label="Printing design slideshow">
                <div class="print-composition" aria-hidden="true">
                    <div class="print-stage">
                        <div class="print-sheet print-slide is-active" data-print-slide>
                            <i class="crop-mark tl"></i><i class="crop-mark tr"></i><i class="crop-mark bl"></i><i class="crop-mark br"></i>
                            <div class="proof-label"><span>CAMAYO / PRINT STUDIO</span><span>01</span></div>
                            <h2>Made<br>to<br><span>print.</span></h2>
                            <div class="proof-graphic"><span></span><span></span><span></span><span></span></div>
                            <div class="proof-footer"><span>IDEAS ON PAPER.</span><span>C / M / Y / K</span></div>
                        </div>
                        <div class="print-sheet print-slide print-slide-color" data-print-slide>
                            <i class="crop-mark tl"></i><i class="crop-mark tr"></i><i class="crop-mark bl"></i><i class="crop-mark br"></i>
                            <div class="proof-label"><span>PHOTO / DOCUMENT PRINTING</span><span>02</span></div>
                            <h2>Quality<br>in every<br><span>print.</span></h2>
                            <div class="color-registration"><span></span><span></span><span></span></div>
                            <div class="proof-footer"><span>PHOTO &amp; DOCUMENT PRINTS.</span><span>FULL COLOR</span></div>
                        </div>
                        <div class="print-sheet print-slide print-slide-bold" data-print-slide>
                            <i class="crop-mark tl"></i><i class="crop-mark tr"></i><i class="crop-mark bl"></i><i class="crop-mark br"></i>
                            <div class="proof-label"><span>CARDS / BANNERS / TARPAULIN</span><span>03</span></div>
                            <h2>Prints<br>for every<br><span>need.</span></h2>
                            <div class="print-lines"><span></span><span></span><span></span><span></span></div>
                            <div class="proof-footer"><span>CARDS, BANNERS &amp; MORE.</span><span>MADE FOR YOU</span></div>
                        </div>
                    </div>
                </div>
                <div class="print-gallery-controls">
                    <div class="print-gallery-dots" aria-label="Choose a design">
                        <button type="button" data-print-dot="0" aria-label="Show Made to print design" aria-pressed="true"></button>
                        <button type="button" data-print-dot="1" aria-label="Show Quality in every print design" aria-pressed="false"></button>
                        <button type="button" data-print-dot="2" aria-label="Show Prints for every need design" aria-pressed="false"></button>
                    </div>
                    <button type="button" class="print-gallery-pause" data-print-pause aria-label="Pause slideshow">Pause slideshow</button>
                </div>
            </div>
        </section>
        <section class="login-form-side" aria-label="Sign in">
            <div class="login-mobile-brand studio-brand"><span class="brand-mark" aria-hidden="true">cm<span>t</span></span><span class="brand-name">Camayo Magic Touch<small>PRINTING SERVICES</small></span></div>
            <div class="login-box">
                <h1>{{ $loginRole === 'admin' ? 'Admin sign in' : 'Employee sign in' }}</h1>
                <p class="login-intro">Manage your products, materials, and sales in one place.</p>
                @if(session('success'))<p class="login-intro" role="status">{{ session('success') }}</p>@endif
                @if($errors->any())<div class="login-error" role="alert">{{ $errors->first() }}</div>@endif
                <form method="POST" action="{{ route($loginRole === 'admin' ? 'login.admin.submit' : 'login.submit') }}">
                    @csrf
                    <div class="login-field"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="Enter your email address" autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false" required autofocus></div>
                    <div class="login-field"><label for="password">Password</label><div class="password-field"><input id="password" name="password" type="password" placeholder="Enter your password" autocomplete="current-password" required><button class="password-toggle" type="button" aria-controls="password" aria-pressed="false" aria-label="Show password" title="Show password" id="togglePassword"><span data-password-show><x-icon name="eye" /></span><span data-password-hide hidden><x-icon name="eye-off" /></span></button></div></div>
                    <button class="login-submit" type="submit"><span>Sign in</span><x-icon name="arrow-left" /></button>
                </form>
                <p class="login-help">@if($loginRole === 'employee')<a class="admin-contact-trigger" href="{{ route('password.request') }}">Forgot password?</a>@else<button type="button" class="admin-contact-trigger" id="openAdminContact" aria-haspopup="dialog" aria-controls="adminContact">Forgot password?</button>@endif</p>
            </div>
        </section>
    </main>
    <dialog class="admin-contact-dialog" id="adminContact" aria-labelledby="adminContactTitle" aria-describedby="adminContactDescription">
        <h2 id="adminContactTitle">Forgot password?</h2>
        <p id="adminContactDescription">To request help recovering your account, contact the shop administrator:</p>
        <a class="admin-contact-email" href="mailto:dlttornado@gmail.com">dlttornado@gmail.com</a>
        <form method="dialog"><button type="submit" autofocus>Close</button></form>
    </dialog>
    <script src="{{ asset('js/login-slideshow.js') }}?v={{ filemtime(public_path('js/login-slideshow.js')) }}" defer></script>
    <script>
        const adminContact = document.getElementById('adminContact');
        document.getElementById('openAdminContact')?.addEventListener('click', () => adminContact.showModal());
        adminContact.addEventListener('click', (event) => {
            if (event.target !== adminContact) return;
            const bounds = adminContact.getBoundingClientRect();
            if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) {
                adminContact.close();
            }
        });
        document.getElementById('togglePassword').addEventListener('click', function () {
            const password = document.getElementById('password');
            const visible = password.type === 'password';
            password.type = visible ? 'text' : 'password';
            const label = visible ? 'Hide password' : 'Show password';
            this.querySelector('[data-password-show]').hidden = visible;
            this.querySelector('[data-password-hide]').hidden = !visible;
            this.setAttribute('aria-label', label);
            this.setAttribute('title', label);
            this.setAttribute('aria-pressed', String(visible));
        });
    </script>
</body>
</html>
