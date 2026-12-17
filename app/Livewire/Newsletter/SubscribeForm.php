<?php

namespace App\Livewire\Newsletter;

use App\Models\Newsletter;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class SubscribeForm extends Component
{
    public string $email = '';

    public string $name = '';

    public bool $success = false;

    public bool $stack = false;

    protected function rules(): array
    {
        return [
            'email' => 'required|email|max:255',
        ];
    }

    protected function messages(): array
    {
        return [
            'email.required' => 'L\'adresse e-mail est obligatoire.',
            'email.email' => 'Veuillez saisir une adresse e-mail valide.',
            'email.unique' => 'Cet email est déjà inscrit.',
        ];
    }

    public function subscribe(): void
    {
        $validated = $this->validate();
        $email = trim((string) $validated['email']);

        $existing = Newsletter::withTrashed()->where('email', $email)->first();

        if ($existing && ! $existing->trashed()) {
            throw ValidationException::withMessages([
                'email' => 'Cet email est déjà inscrit.',
            ]);
        }

        if ($existing) {
            $existing->restore();
            $existing->update([
                'is_active' => true,
                'subscribed_at' => now(),
            ]);
        } else {
            Newsletter::create([
                'email' => $email,
                'is_active' => true,
                'subscribed_at' => now(),
            ]);
        }

        $this->success = true;
        $this->email = '';
        $this->name = '';
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.site.newsletter.subscribe-form');
    }
}
