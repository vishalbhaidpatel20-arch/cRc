<?php

$props['formFields'] = self::data('partials._form-fields', (['module' => 'contact', 'model' => $contact, 'data' => ['companies' => $companies, 'modules' => $allModules]]) + get_defined_vars());
