<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#14362f">
  <title>{{ request()->is('register') ? 'Create workspace' : 'Sign in' }} · StockPilot</title>
  <style>
    *{box-sizing:border-box}body{margin:0;background:#f1f4f1;color:#19342c;font:15px/1.5 Inter,ui-sans-serif,system-ui,sans-serif}.shell{min-height:100vh;display:grid;grid-template-columns:1.1fr .9fr}.story{background:#173c32;color:#f5faf6;padding:clamp(32px,7vw,100px);display:flex;flex-direction:column;justify-content:space-between}.mark{display:flex;align-items:center;gap:11px;font-weight:700;letter-spacing:-.04em}.mark i{font-style:normal;background:#80bf9b;color:#173c32;width:34px;height:34px;border-radius:10px;display:grid;place-items:center}.story h1{font-size:clamp(38px,5vw,62px);line-height:1.02;letter-spacing:-.06em;max-width:600px;margin:0}.story p{color:#b8d0c0;max-width:490px}.copy{font-size:12px;color:#98b3a1}.formwrap{display:grid;place-items:center;padding:28px}.formbox{width:min(420px,100%)}h2{font-size:28px;letter-spacing:-.05em;margin:0 0 8px}.sub{color:#73857a;margin:0 0 27px}.field{display:grid;gap:7px;margin:15px 0}.field label{font-size:12px;font-weight:650}.field input{width:100%;border:1px solid #d9e2dc;border-radius:7px;background:#fff;padding:12px 13px;font:inherit;outline-color:#6bac87}.submit{width:100%;background:#236b4b;color:white;border:0;border-radius:7px;padding:13px;font:inherit;font-weight:650;margin-top:10px;cursor:pointer}.link{color:#236b4b;text-decoration:none;font-weight:650}.tail{margin-top:18px;color:#718177;font-size:13px}.error{font-size:12px;color:#a73333}.remember{display:flex;align-items:center;gap:8px;color:#607267;font-size:12px;margin:15px 0}.remember input{accent-color:#236b4b}@media(max-width:760px){.shell{grid-template-columns:1fr}.story{min-height:270px;padding:28px}.story h1{font-size:38px}.formwrap{padding:35px 24px}}
  </style>
</head>
<body>
@php($isRegister = request()->is('register'))
<main class="shell">
  <section class="story"><div class="mark"><i>S</i> StockPilot</div><div><h1>Make every unit count.</h1><p>Keep inventory movements clear across every stockroom, location, and team.</p></div><span class="copy">Independent open source software by Kevin Hakizimana.</span></section>
  <section class="formwrap"><div class="formbox">
    <h2>{{ $isRegister ? 'Create your workspace' : 'Welcome back' }}</h2>
    <p class="sub">{{ $isRegister ? 'Start with a private inventory workspace.' : 'Sign in to continue managing stock.' }}</p>
    <form method="post" action="{{ $isRegister ? route('register.store') : route('login.store') }}">
      @csrf
      @if($isRegister)<div class="field"><label for="name">Your name</label><input id="name" name="name" value="{{ old('name') }}" autocomplete="name" required maxlength="120">@error('name')<span class="error">{{ $message }}</span>@enderror</div>@endif
      <div class="field"><label for="email">Email address</label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>@error('email')<span class="error">{{ $message }}</span>@enderror</div>
      <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="{{ $isRegister ? 'new-password' : 'current-password' }}" required>@error('password')<span class="error">{{ $message }}</span>@enderror</div>
      @if($isRegister)<div class="field"><label for="password_confirmation">Confirm password</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required></div>@else<label class="remember"><input name="remember" type="checkbox" value="1"> Keep me signed in</label>@endif
      <button class="submit">{{ $isRegister ? 'Create account' : 'Sign in' }}</button>
    </form>
    <p class="tail">{{ $isRegister ? 'Already have an account?' : 'New to StockPilot?' }} <a class="link" href="{{ $isRegister ? route('login') : route('register') }}">{{ $isRegister ? 'Sign in' : 'Create an account' }}</a></p>
  </div></section>
</main>
</body>
</html>
