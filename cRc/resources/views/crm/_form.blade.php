{{--
  Generic CRM form fields. Expects $record and $fields: a list of
    ['name' => column, 'label' => text, 'type' => text|email|url|tel|number|date|datetime-local|textarea|select,
     'options' => [value => label] (select), 'empty' => first blank option text, 'required' => bool, 'max' => maxlength,
     'step' => number step, 'min' / 'max_value' => number range, 'value' => value instead of $record's]
  plus $formOwners (admins only) for the owner picker. Pass $scope (the pop-up's marker) when several pop-ups share a
  page, so typed values and errors from a failed submit only show in the pop-up that was submitted.
--}}
@php
    $active = ! isset($scope) || old('_modal') === $scope;
    $current = function (array $f) use ($record) {
        $v = array_key_exists('value', $f) ? $f['value'] : $record->{$f['name']};
        if ($v instanceof \DateTimeInterface) {
            $v = $v->format(($f['type'] ?? '') === 'datetime-local' ? 'Y-m-d\TH:i' : 'Y-m-d');
        }

        return $v;
    };
    $val = fn (array $f) => $active ? old($f['name'], $current($f)) : $current($f);
    $err = fn (string $name) => $active ? $errors->first($name) : '';
    $owners = $formOwners ?? collect();
@endphp

@foreach($fields as $f)
    @php
        $type = $f['type'] ?? 'text';
        $value = $val($f);
    @endphp
    <label>{{ $f['label'] }}{{ ! empty($f['required']) ? ' *' : '' }}</label>
    @if($type === 'select')
        <select name="{{ $f['name'] }}" @required(! empty($f['required']))>
            @isset($f['empty'])<option value="">{{ $f['empty'] }}</option>@endisset
            @foreach($f['options'] as $optValue => $optLabel)<option value="{{ $optValue }}" @selected((string) $value === (string) $optValue)>{{ $optLabel }}</option>@endforeach
        </select>
    @elseif($type === 'textarea')
        <textarea name="{{ $f['name'] }}" rows="{{ $f['rows'] ?? 3 }}" @if(isset($f['max'])) maxlength="{{ $f['max'] }}" @endif @required(! empty($f['required']))>{{ $value }}</textarea>
    @else
        <input name="{{ $f['name'] }}" type="{{ $type }}" value="{{ $value }}"
               @if(isset($f['max'])) maxlength="{{ $f['max'] }}" @endif
               @if(isset($f['min'])) min="{{ $f['min'] }}" @endif
               @if(isset($f['max_value'])) max="{{ $f['max_value'] }}" @endif
               @if(isset($f['step'])) step="{{ $f['step'] }}" @endif
               @if(in_array($type, ['number'], true)) inputmode="decimal" @elseif($type === 'tel') inputmode="tel" @endif
               @required(! empty($f['required']))>
    @endif
    @if($err($f['name']))<div class="error">{{ $err($f['name']) }}</div>@endif
@endforeach

@if($owners->isNotEmpty())
    <label>Owner</label>
    <select name="owner_id">
        @foreach($owners as $o)<option value="{{ $o->user_id }}" @selected((int) ($active ? old('owner_id', $record->owner_id) : $record->owner_id) === $o->user_id)>{{ $o->full_name }}</option>@endforeach
    </select>
    @if($err('owner_id'))<div class="error">{{ $err('owner_id') }}</div>@endif
@endif
