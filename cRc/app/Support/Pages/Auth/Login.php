<?php

$props['title'] = 'Log in';
$props['logo'] = self::data('partials.logo', (['class' => 'login-badge', 'decorative' => true]) + get_defined_vars());
$props['logo2'] = self::data('partials.logo', (['class' => 'login-badge', 'decorative' => true]) + get_defined_vars());
$props['login'] = url('/login');
$props['csrf_token'] = csrf_token();
$props['email'] = $errors->has('email') ? 'invalid' : '';
$props['inputEmail'] = old('email');
$props['errorEmail'] = (bool) ($errors->has('email'));
if ($props['errorEmail']) {
    $message = $errors->first('email');
    $props['message'] = $message;
}
$props['password'] = $errors->has('password') ? 'invalid' : '';
$props['errorPassword'] = (bool) ($errors->has('password'));
if ($props['errorPassword']) {
    $message = $errors->first('password');
    $props['message2'] = $message;
}
