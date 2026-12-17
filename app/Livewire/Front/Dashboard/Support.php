<?php

namespace App\Livewire\Front\Dashboard;

use App\Models\SupportTicket;
use App\Services\NotificationService;
use App\Support\Params;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Support extends Component
{
    use WithPagination;

    public $subject = '';

    public $message = '';

    public $category = 'general';

    public $priority = 'medium';

    public $showCreateModal = false;

    protected $rules = [
        'subject' => 'required|string|min:5|max:255',
        'message' => 'required|string|min:10|max:2000',
        'category' => 'required|in:general,technical,account,form,other',
        'priority' => 'required|in:low,medium,high,urgent',
    ];

    public function openCreateModal()
    {
        $this->reset(['subject', 'message', 'category', 'priority']);
        $this->showCreateModal = true;
    }

    public function createTicket()
    {
        $this->validate();

        $ticket = SupportTicket::create([
            'candidat_id' => Auth::guard('candidat')->id(),
            'subject' => $this->subject,
            'message' => $this->message,
            'category' => $this->category,
            'priority' => $this->priority,
            'status' => 'open',
        ]);

        try {
            $candidat = Auth::guard('candidat')->user();
            $name = trim(($candidat->prenom ?? '').' '.($candidat->nom ?? '')) ?: 'Un candidat';

            app(NotificationService::class)->notify('request.new', [
                'title' => 'Nouvelle demande support : '.$this->subject,
                'message' => $name.' a créé une demande de support ('.$this->priority.').',
                'url' => route('admin.support.tickets'),
                'subject' => $ticket,
                'dedupe' => 'support-ticket-'.$ticket->id,
            ]);
        } catch (\Throwable) {
        }

        $this->showCreateModal = false;
        $this->reset(['subject', 'message', 'category', 'priority']);
        $this->dispatch('alert', type: 'success', title: 'Ticket créé', message: 'Votre ticket a été créé avec succès. Notre équipe va vous répondre bientôt.');
    }

    public function render()
    {
        $tickets = SupportTicket::where('candidat_id', Auth::guard('candidat')->id())
            ->latest()
            ->paginate(Params::perPage('compact', 10));

        return view('livewire.candidat.dashboard.support', [
            'tickets' => $tickets,
        ]);
    }
}
