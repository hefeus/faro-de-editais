<?php

namespace App\Mail;

use App\Models\Alert;
use App\Models\Licitacao;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DailyAlertDigest extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param  Collection<int, Licitacao>  $licitacoes
     */
    public function __construct(
        public Alert $alert,
        public Collection $licitacoes,
        public int $total,
    ) {}

    public function envelope(): Envelope
    {
        $descricao = $this->alert->palavra_chave ?? $this->alert->uf?->value;
        $novas = $this->total === 1 ? '1 nova licitação' : "{$this->total} novas licitações";

        return new Envelope(subject: "{$novas} para \"{$descricao}\"");
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.alerts.daily-digest',
            with: [
                'painelUrl' => route('licitacoes.index', array_filter([
                    ...$this->alert->filters()->toArray(),
                    'periodo' => '7d',
                ])),
                'alertasUrl' => route('alertas.index'),
                'restantes' => max(0, $this->total - $this->licitacoes->count()),
            ],
        );
    }
}
