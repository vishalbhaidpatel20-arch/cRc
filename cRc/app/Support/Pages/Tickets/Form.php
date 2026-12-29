<?php

$editing = $ticket->exists;
$isAdmin = auth()->user()->isAdmin();
$props['title'] = $editing ? 'Edit ticket' : 'New ticket';
$props['editing'] = $editing ? 'Edit '.$ticket->ticket_no : 'New ticket';
$props['ticketsUpdateUrl'] = $editing ? route('tickets.update', $ticket) : route('tickets.store');
$props['csrf_token'] = csrf_token();
$props['showEditing'] = (bool) ($editing);
if ($props['showEditing']) {
}
$props['fields'] = self::data('tickets._fields', get_defined_vars());
$props['editing2'] = $editing ? 'Save changes' : 'Create ticket';
$props['ticketsShowUrl'] = $editing ? route('tickets.show', $ticket) : route('tickets.index');
