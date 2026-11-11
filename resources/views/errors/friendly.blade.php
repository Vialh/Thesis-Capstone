<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $title }} | Camayo Magic Touch</title>
<style>body{margin:0;background:#f5f6fa;color:#202738;font:16px/1.6 system-ui,sans-serif;display:grid;min-height:100vh;place-items:center}main{margin:24px;padding:40px;max-width:540px;background:white;border-radius:20px;box-shadow:0 12px 50px #20273812}small{color:#666}h1{line-height:1.2}nav{display:flex;gap:12px;flex-wrap:wrap;margin-top:24px}a{padding:10px 18px;border-radius:8px;background:#263b78;color:white;text-decoration:none}p{color:#505a6c}</style></head>
<body><main><small>CAMAYO MAGIC TOUCH · {{ $status }}</small><h1>{{ $title }}</h1><p role="alert">{{ $message }}</p>
@if(in_array($status, [500,503]))<p>For sales, payments, and stock changes, check the relevant history before submitting again.</p>@endif
<nav>@if($list)<a href="{{ $list['url'] }}">{{ $list['label'] }}</a>@endif<a href="{{ url('/') }}">Back to dashboard</a>@if(in_array($status, [401,419]))<a href="{{ url('/login') }}">Sign in again</a>@endif</nav></main></body></html>
