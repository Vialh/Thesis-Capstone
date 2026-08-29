<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - Camayo Magic Touch</title>

    <style>
        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            width: 100%;
            min-height: 100%;
        }

        body {
            font-family: Arial, sans-serif;
            background: #e9e9e9;
            min-height: 100vh;
        }

        /* Top bar */
        .top-bar {
            width: 100%;
            height: clamp(18px, 1.5vw, 30px);
            background: #252d3a;
        }

        /* Center login area */
        .login-container {
            min-height: calc(100vh - clamp(18px, 1.5vw, 30px));
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 30px 20px;
        }

        /* Login box */
        .login-box {
            width: min(90vw, 420px);
            text-align: center;
        }

        /* Title */
        .login-box h1 {
            font-family: Georgia, serif;
            font-size: clamp(24px, 3vw, 38px);
            letter-spacing: clamp(1px, 0.2vw, 3px);
            color: #a55555;
            margin: 0 0 clamp(30px, 4vw, 50px);
        }

        /* Inputs */
        .login-box input {
            display: block;
            width: min(75vw, 300px);
            height: clamp(38px, 4vw, 48px);
            margin: 0 auto 12px;
            padding: 8px 14px;

            border: none;
            border-radius: 2px;

            background: #dedede;
            color: #222;

            font-size: clamp(13px, 1.2vw, 16px);

            outline: none;

            transition: background 0.2s ease;
        }

        .login-box input::placeholder {
            color: #555;
        }

        .login-box input:focus {
            background: #d4d4d4;
        }

        /* Login button */
        .login-box button {
            width: min(35vw, 120px);
            height: clamp(36px, 3.5vw, 45px);

            margin-top: 18px;

            border: none;
            border-radius: 2px;

            background: #dedede;
            color: #222;

            font-size: clamp(13px, 1.2vw, 16px);

            cursor: pointer;

            transition:
                background 0.2s ease,
                transform 0.1s ease;
        }

        .login-box button:hover {
            background: #d0d0d0;
        }

        .login-box button:active {
            transform: scale(0.98);
        }

        /* Error message */
        .error {
            width: min(75vw, 300px);
            margin: 12px auto;

            color: #a00000;

            font-size: clamp(12px, 1vw, 14px);
        }

        /* Smaller screens */
        @media (max-width: 600px) {

            .login-container {
                padding: 20px;
            }

            .login-box {
                width: 100%;
            }

            .login-box h1 {
                font-size: clamp(22px, 7vw, 30px);
                margin-bottom: 35px;
            }

            .login-box input {
                width: min(85vw, 320px);
                height: 44px;
            }

            .login-box button {
                width: 110px;
                height: 42px;
            }

            .error {
                width: min(85vw, 320px);
            }
        }

        /* Very small phones */
        @media (max-width: 350px) {

            .login-box h1 {
                font-size: 21px;
            }

            .login-box input {
                width: 90vw;
            }

            .error {
                width: 90vw;
            }
        }

        /* Large screens */
        @media (min-width: 1600px) {

            .login-box {
                width: 500px;
            }

            .login-box h1 {
                font-size: 42px;
            }

            .login-box input {
                width: 350px;
                height: 52px;
            }

            .login-box button {
                width: 140px;
                height: 50px;
            }
        }
    </style>
</head>

<body>

    <div class="top-bar"></div>

    <div class="login-container">

        <div class="login-box">

            <h1>Camayo Magic Touch</h1>

            <form method="POST" action="{{ route('login.submit') }}">
                @csrf

                <input
                    type="text"
                    name="username"
                    placeholder="EMAIL OR USERNAME"
                    value="{{ old('username') }}"
                    required
                >

                <input
                    type="password"
                    name="password"
                    placeholder="PASSWORD"
                    required
                >

                @if ($errors->any())
                    <div class="error">
                        {{ $errors->first() }}
                    </div>
                @endif

                <button type="submit">LOGIN</button>

            </form>

        </div>

    </div>

</body>
</html>