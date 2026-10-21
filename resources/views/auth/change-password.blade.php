<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - Camayo Magic Touch</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #eef2f8; color: #172033; font-family: Arial, Helvetica, sans-serif; }
        .password-card { width: min(100%, 480px); padding: 36px; background: #fff; border: 1px solid #e1e7f0; border-radius: 16px; box-shadow: 0 20px 60px rgba(23, 32, 51, .14); }
        h1 { margin: 0 0 10px; font-size: 27px; }
        .intro { margin: 0 0 24px; color: #596579; line-height: 1.5; }
        label { display: block; margin: 16px 0 7px; font-size: 14px; font-weight: 700; }
        .password-field { display: flex; gap: 8px; }
        input { min-width: 0; flex: 1; padding: 12px; border: 1px solid #ccd5e2; border-radius: 8px; font-size: 15px; }
        input:focus { outline: 3px solid rgba(33, 103, 237, .18); border-color: #2167ed; }
        .toggle { padding: 0 12px; border: 1px solid #ccd5e2; border-radius: 8px; background: #f7f9fc; color: #21457f; font-weight: 700; cursor: pointer; }
        .requirements { margin: 20px 0; padding: 14px 18px; border-radius: 8px; background: #f5f7fb; color: #465369; font-size: 14px; line-height: 1.6; }
        .errors { margin: 16px 0; padding: 12px 16px; border-radius: 8px; background: #fee4e2; color: #9f1d16; }
        .errors ul { margin: 7px 0 0; padding-left: 20px; }
        .submit { width: 100%; margin-top: 4px; padding: 13px 16px; border: 0; border-radius: 8px; background: #2167ed; color: white; font-size: 15px; font-weight: 700; cursor: pointer; }
        .submit:hover { background: #174fb5; }
        .logout { margin: 16px 0 0; text-align: center; }
        .logout button { border: 0; background: none; color: #596579; text-decoration: underline; cursor: pointer; font: inherit; }
        @media (max-width: 480px) { .password-card { padding: 26px 20px; } }
    </style>
</head>
<body>
    <main class="password-card">
        <h1>Change your password</h1>
        <p class="intro">For your account's security, choose a new password before continuing to the employee dashboard.</p>

        @if ($errors->any())
            <div class="errors" role="alert">
                <strong>Please correct the following:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('password.change.update') }}">
            @csrf
            <label for="current_password">Current or temporary password</label>
            <div class="password-field">
                <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                <button class="toggle" type="button" data-toggle="current_password" aria-label="Show current password">Show</button>
            </div>

            <label for="new_password">New password</label>
            <div class="password-field">
                <input id="new_password" name="new_password" type="password" autocomplete="new-password" required>
                <button class="toggle" type="button" data-toggle="new_password" aria-label="Show new password">Show</button>
            </div>

            <label for="new_password_confirmation">Confirm new password</label>
            <div class="password-field">
                <input id="new_password_confirmation" name="new_password_confirmation" type="password" autocomplete="new-password" required>
                <button class="toggle" type="button" data-toggle="new_password_confirmation" aria-label="Show password confirmation">Show</button>
            </div>

            <div class="requirements">
                <strong>Password requirements</strong>
                <ul>
                    <li>At least 8 characters</li>
                    <li>Must be different from your current temporary password</li>
                    <li>Both new password fields must match</li>
                </ul>
            </div>

            <button class="submit" type="submit">Change Password</button>
        </form>

        <form class="logout" method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit">Log out</button>
        </form>
    </main>
    <script>
        document.querySelectorAll('[data-toggle]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.toggle);
                const showing = input.type === 'password';
                input.type = showing ? 'text' : 'password';
                button.textContent = showing ? 'Hide' : 'Show';
                button.setAttribute('aria-label', `${showing ? 'Hide' : 'Show'} ${input.labels[0].textContent.toLowerCase()}`);
            });
        });
    </script>
</body>
</html>
