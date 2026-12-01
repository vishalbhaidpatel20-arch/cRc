<?php

namespace App\Http\Requests\Template;

use App\Models\MessageTemplate;
use App\Services\TemplateRenderer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Creating and editing a message template (admin only: see the routes). */
class MessageTemplateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120',
                // The same name may exist once per channel (email + whatsapp).
                Rule::unique('message_templates', 'name')
                    ->where('channel', $this->input('channel'))
                    ->ignore($this->route('template')?->template_id, 'template_id')],
            'category' => ['required', Rule::in(MessageTemplate::CATEGORIES)],
            'channel' => ['required', Rule::in(MessageTemplate::CHANNELS)],
            'subject' => ['nullable', 'string', 'max:200', 'required_if:channel,email'],
            'body' => ['required', 'string', 'max:5000'],
        ];
    }

    /** Only the fixed list of placeholders may be used. Checked once the other rules have passed. */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            // A WhatsApp subject is thrown away, so it is not checked either.
            $subject = $this->input('channel') === 'whatsapp' ? '' : (string) $this->input('subject');
            $unknown = app(TemplateRenderer::class)->unknownPlaceholders($subject."\n".$this->input('body'));

            if ($unknown !== []) {
                $tokens = fn (array $names) => implode(', ', array_map(fn ($p) => MessageTemplate::token($p), $names));
                $validator->errors()->add('body', 'Unknown placeholder(s): '.$tokens($unknown)
                    .'. Allowed: '.$tokens(array_keys(MessageTemplate::PLACEHOLDERS)).'.');
            }
        }];
    }

    /** The template columns. */
    public function templateData(): array
    {
        $data = $this->validated();

        if ($data['channel'] === 'whatsapp') {
            $data['subject'] = null;   // WhatsApp messages have no subject line
        }

        return $data;
    }
}
