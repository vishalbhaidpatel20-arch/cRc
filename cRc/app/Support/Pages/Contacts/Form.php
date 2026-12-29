<?php

$editing = $contact->exists;
$props['title'] = $editing ? 'Edit contact' : 'New contact';
$props['editing'] = $editing ? 'Edit contact' : 'New contact';
$props['contactsUpdateUrl'] = $editing ? route('contacts.update', $contact) : route('contacts.store');
$props['csrf_token'] = csrf_token();
$props['showEditing'] = (bool) ($editing);
if ($props['showEditing']) {
}
$props['fields'] = self::data('contacts._fields', get_defined_vars());
$props['editing2'] = $editing ? 'Save changes' : 'Create contact';
$props['contactsShowUrl'] = $editing ? route('contacts.show', $contact) : route('contacts.index');
