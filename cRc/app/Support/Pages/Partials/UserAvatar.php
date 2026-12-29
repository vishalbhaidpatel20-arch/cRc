<?php

$photo = $user->photoUrl();
$props['class'] = $class;
$props['photo'] = $photo ? 'has-photo' : '';
$props['showPhoto'] = (bool) ($photo);
if ($props['showPhoto']) {
    $props['photo2'] = $photo;
} else {
    $props['initials'] = $user->initials();
}
