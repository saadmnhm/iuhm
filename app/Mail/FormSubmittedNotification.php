<?php

namespace App\Mail;

use App\Models\DynamicFormSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Route;

class FormSubmittedNotification extends Mailable
{
    use Queueable, SerializesModels;

    public DynamicFormSubmission $submission;

    public string $candidatName = '';

    public ?string $candidatEmail = null;

    public ?string $candidatPhone = null;

    public ?string $candidatMatricule = null;

    public string $formTitle = '';

    public ?string $projectTitle = null;

    public string $submittedAtLabel = '';

    public ?string $adminUrl = null;

    public function __construct(DynamicFormSubmission $submission)
    {
        $this->submission = $submission;

        $candidat = null;
        $form = null;
        $project = null;

        try {
            $candidat = $submission->candidat;
        } catch (\Throwable) {
        }
        try {
            $form = $submission->form;
        } catch (\Throwable) {
        }
        try {
            $project = $submission->programe;
        } catch (\Throwable) {
        }

        $this->candidatName = trim(($candidat->prenom ?? '').' '.($candidat->nom ?? ''));
        $this->candidatEmail = $candidat->email ?? null;
        $this->candidatPhone = $candidat->phone ?? null;
        $this->candidatMatricule = $candidat->matricule ?? null;
        $this->formTitle = (string) ($form->title ?? ('Formulaire #'.$submission->dynamic_form_id));
        $this->projectTitle = $project->project_name ?? null;
        $this->submittedAtLabel = ($submission->submitted_at ?? now())->format('d/m/Y à H:i');

        if ($submission->candidat_id && Route::has('admin.candidat.submissions')) {
            try {
                $this->adminUrl = route('admin.candidat.submissions', [
                    'id' => $submission->candidat_id,
                    'projectId' => $submission->programe_id ?? null,
                ]);
            } catch (\Throwable) {
                $this->adminUrl = null;
            }
        }
    }

    public function envelope(): Envelope
    {
        $label = $this->candidatName !== ''
            ? ' — '.$this->candidatName
            : '';

        return new Envelope(
            subject: 'Nouvelle soumission : '.$this->formTitle.$label,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.admin.form-submitted',
        );
    }
}
