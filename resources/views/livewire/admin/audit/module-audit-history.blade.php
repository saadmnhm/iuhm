<div>
    @forelse($logs as $log)
        <div class="flex items-start gap-3 border-b border-slate-100 py-3 last:border-0" wire:key="audit-{{ $log->id }}">
            <span class="mt-0.5 inline-flex shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold {{ $log->status === 'denied' ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">
                {{ \App\Models\AuditLog::ACTION_LABELS[$log->action] ?? $log->action }}
            </span>
            <div class="min-w-0 flex-1">
                <p class="text-sm text-slate-700">{{ $log->description }}</p>
                <p class="mt-0.5 text-xs text-slate-400">
                    {{ optional($log->user)->name ?? ($log->user_type === 'candidat' ? 'Candidat' : 'Système') }}
                    · {{ $log->created_at?->format('d/m/Y H:i') }}
                    @if($log->ip_address) · {{ $log->ip_address }} @endif
                </p>
                @if(!empty($log->old_values) || !empty($log->new_values))
                    <details class="mt-1 text-xs">
                        <summary class="cursor-pointer font-semibold text-[#0f1d57]">Détail avant / après</summary>
                        <pre class="mt-1 overflow-x-auto rounded-lg bg-slate-100 p-2">@json(['avant' => $log->old_values, 'après' => $log->new_values])</pre>
                    </details>
                @endif
            </div>
        </div>
    @empty
        <p class="py-3 text-sm text-slate-400">Aucun événement d'audit pour ce périmètre.</p>
    @endforelse
    <a href="{{ $centerUrl }}" wire:navigate class="mt-2 inline-flex items-center gap-1 text-sm font-semibold text-[#0f1d57] hover:underline">
        Voir le journal complet <i class="ri-arrow-right-line"></i>
    </a>
</div>
