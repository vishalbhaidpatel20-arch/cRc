<?php

$mine = fn ($marker, $key) => old('_modal') === $marker ? old($key) : null;
$testMail = config('mail.default') === 'log';
$props['modal'] = self::data('components.modal', (['id' => 'call-log-modal', 'marker' => 'call-log', 'title' => 'Save this call', 'action' => route('contacts.interactions.store', $contact), 'submit' => 'Save in log', 'note' => 'Write it down when the call is over. If you did not get through, say so, or press Cancel to save nothing.']));
$props['reachAbout'] = self::data('contacts._reach-about', (['marker' => 'call-log']) + get_defined_vars());
$props['summary'] = $mine('call-log', 'summary');
$props['showInputModal'] = (bool) (old('_modal') === 'call-log');
if ($props['showInputModal']) {
    $props['errorSummary'] = (bool) ($errors->has('summary'));
    if ($props['errorSummary']) {
        $message = $errors->first('summary');
        $props['message'] = $message;
    }
}
$props['modal2'] = self::data('components.modal', (['id' => 'email-modal', 'marker' => 'email', 'title' => 'Send email', 'action' => route('contacts.email.send', $contact), 'submit' => 'Send email', 'wide' => true, 'note' => $testMail ? 'Test mode: mail is not set up yet, so nothing will really be delivered.' : 'Replies come to '.auth()->user()->email.'.']));
$props['full_name'] = $contact->full_name;
$props['email'] = $contact->email;
$props['showIsNotEmpty'] = (bool) ($templates->where('channel', 'email')->isNotEmpty());
if ($props['showIsNotEmpty']) {
    $props['emailRows'] = [];
    foreach ($templates->where('channel', 'email') as $tpl) {
        $item1 = [];
        $item1['template_id'] = $tpl->template_id;
        $item1['subject'] = $renderedAll[$tpl->template_id]['subject'] ?? '';
        $item1['body'] = $renderedAll[$tpl->template_id]['body'] ?? '';
        $item1['category'] = $tpl->category;
        $item1['name'] = $tpl->name;
        $props['emailRows'][] = $item1;
    }
}
$props['subject'] = $mine('email', 'subject');
$props['message2'] = $mine('email', 'message');
$props['showInputModal2'] = (bool) (old('_modal') === 'email');
if ($props['showInputModal2']) {
    $props['errorSubject'] = (bool) ($errors->has('subject'));
    if ($props['errorSubject']) {
        $message = $errors->first('subject');
        $props['message3'] = $message;
    }
    $props['errorMessage'] = (bool) ($errors->has('message'));
    if ($props['errorMessage']) {
        $message = $errors->first('message');
        $props['message4'] = $message;
    }
}
$props['reachAbout2'] = self::data('contacts._reach-about', (['marker' => 'email']) + get_defined_vars());
