<?php

use App\Actions\Alerts\SendDailyAlertDigests;
use App\Mail\DailyAlertDigest;
use App\Models\Alert;
use App\Models\Licitacao;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->travelTo(now()->setTime(10, 0));
    $this->alert = Alert::factory()->create([
        'palavra_chave' => 'trator',
        'uf' => 'RN',
        'created_at' => now()->subDays(3),
    ]);
});

function sendDigests(): int
{
    return app(SendDailyAlertDigests::class)();
}

it('sends one e-mail with the new matching licitações', function () {
    Mail::fake();
    Licitacao::factory()->count(2)->create(['objeto' => 'Locação de trator', 'uf' => 'RN']);
    Licitacao::factory()->create(['objeto' => 'Locação de trator', 'uf' => 'SP']);
    Licitacao::factory()->create(['objeto' => 'Material de escritório', 'uf' => 'RN']);

    expect(sendDigests())->toBe(1);

    Mail::assertQueued(DailyAlertDigest::class, fn (DailyAlertDigest $mail): bool => $mail->hasTo($this->alert->user->email)
        && $mail->total === 2
        && $mail->licitacoes->count() === 2);
    expect(DB::table('alert_deliveries')->where('alert_id', $this->alert->id)->count())->toBe(2)
        ->and($this->alert->fresh()->last_sent_at)->not->toBeNull();
});

it('does not send the same licitação twice', function () {
    Mail::fake();
    Licitacao::factory()->create(['objeto' => 'Locação de trator', 'uf' => 'RN']);

    sendDigests();
    $secondRun = sendDigests();

    expect($secondRun)->toBe(0);
    Mail::assertQueuedCount(1);
});

it('sends nothing when there is nothing new', function () {
    Mail::fake();

    expect(sendDigests())->toBe(0);
    Mail::assertNothingQueued();
});

it('catches licitações synced late, even if published days ago', function () {
    Mail::fake();
    Licitacao::factory()->create([
        'objeto' => 'Locação de trator',
        'uf' => 'RN',
        'publicada_em' => now()->subDays(2),
        'created_at' => now()->subHour(),
    ]);

    expect(sendDigests())->toBe(1);
});

it('ignores licitações synced before the alert existed', function () {
    Mail::fake();
    Licitacao::factory()->create([
        'objeto' => 'Locação de trator',
        'uf' => 'RN',
        'created_at' => now()->subDays(5),
    ]);

    expect(sendDigests())->toBe(0);
});

it('looks back at most seven days', function () {
    Mail::fake();
    $this->alert->update(['created_at' => now()->subMonth()]);
    Licitacao::factory()->create(['objeto' => 'Locação de trator', 'uf' => 'RN', 'created_at' => now()->subDays(8)]);

    expect(sendDigests())->toBe(0);
});

it('skips paused alerts and unverified users', function () {
    Mail::fake();
    $this->alert->update(['ativo' => false]);
    Alert::factory()->for(User::factory()->unverified())->create(['palavra_chave' => 'trator', 'created_at' => now()->subDays(3)]);
    Licitacao::factory()->create(['objeto' => 'Locação de trator', 'uf' => 'RN']);

    expect(sendDigests())->toBe(0);
});

it('skips suspended users', function () {
    Mail::fake();
    $this->alert->user->forceFill(['suspended_at' => now()])->save();
    Licitacao::factory()->create(['objeto' => 'Locação de trator', 'uf' => 'RN']);

    expect(sendDigests())->toBe(0);
    Mail::assertNothingQueued();
});

it('limits the e-mail to the most recent licitações but records all', function () {
    Mail::fake();
    Licitacao::factory()->count(SendDailyAlertDigests::MAX_ITEMS_IN_EMAIL + 5)->create(['objeto' => 'Locação de trator', 'uf' => 'RN']);

    sendDigests();

    Mail::assertQueued(DailyAlertDigest::class, fn (DailyAlertDigest $mail): bool => $mail->total === 35
        && $mail->licitacoes->count() === SendDailyAlertDigests::MAX_ITEMS_IN_EMAIL);
    expect(DB::table('alert_deliveries')->count())->toBe(35);
});

it('renders the digest e-mail', function () {
    $licitacao = Licitacao::factory()->create(['objeto' => 'Locação de trator', 'uf' => 'RN', 'valor_estimado' => 72000]);

    $mail = new DailyAlertDigest($this->alert, Licitacao::query()->whereKey($licitacao->id)->get(), 1);

    $mail->assertHasSubject('1 nova licitação para "trator"');
    $mail->assertSeeInHtml('Locação de trator');
    $mail->assertSeeInHtml('R$ 72.000,00');
    $mail->assertSeeInHtml(route('licitacoes.show', $licitacao));
});

it('renders the plain-text digest without HTML entities', function () {
    $licitacao = Licitacao::factory()->create(['objeto' => 'Locação de trator & reboque', 'uf' => 'RN']);

    $mail = new DailyAlertDigest($this->alert, Licitacao::query()->whereKey($licitacao->id)->get(), 1);

    $mail->assertSeeInText('Palavra-chave "trator"');
    $mail->assertSeeInText('Locação de trator & reboque');
    $mail->assertSeeInText('palavra_chave=trator&uf=RN&periodo=7d');
    $mail->assertDontSeeInText('&quot;');
    $mail->assertDontSeeInText('&amp;');
});

it('runs from the scheduled command', function () {
    Mail::fake();
    Licitacao::factory()->create(['objeto' => 'Locação de trator', 'uf' => 'RN']);

    $this->artisan('alerts:send-digests')
        ->expectsOutput('1 resumos enfileirados.')
        ->assertSuccessful();
});
