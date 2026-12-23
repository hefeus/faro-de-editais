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

        return new Envelope(subject: __(':title for ":description"', [
            'title' => $this->titulo(),
            'description' => $descricao,
        ]));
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
        return trans_choice(':count new tender|:count new tenders', $this->total);
    }

    private function descricaoFiltros(): string
    {
        return collect([
            $this->alert->palavra_chave === null ? __('Any object') : __('Keyword ":keyword"', ['keyword' => $this->alert->palavra_chave]),
            $this->alert->uf->value ?? __('all states'),
            $this->alert->somente_abertas ? __('open only') : null,
        ])->filter()->implode(' · ');
    }
}
