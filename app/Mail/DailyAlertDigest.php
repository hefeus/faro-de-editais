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

        return new Envelope(subject: "{$this->titulo()} para \"{$descricao}\"");
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.alerts.daily-digest',
            text: 'mail.alerts.daily-digest-text',
            with: [
                'titulo' => $this->titulo(),
                'descricaoFiltros' => $this->descricaoFiltros(),
                'painelUrl' => route('licitacoes.index', array_filter([
                    ...$this->alert->filters()->toArray(),
                    'periodo' => '7d',
                ])),
                'alertasUrl' => route('alertas.index'),
                'restantes' => max(0, $this->total - $this->licitacoes->count()),
            ],
        );
    }

    private function titulo(): string
    {
        return $this->total === 1 ? '1 nova licitação' : "{$this->total} novas licitações";
    }

    private function descricaoFiltros(): string
    {
        return collect([
            $this->alert->palavra_chave === null ? 'Qualquer objeto' : "Palavra-chave \"{$this->alert->palavra_chave}\"",
            $this->alert->uf->value ?? 'todos os estados',
            $this->alert->somente_abertas ? 'somente abertas' : null,
        ])->filter()->implode(' · ');
    }
}
