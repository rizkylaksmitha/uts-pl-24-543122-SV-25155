<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PendaftaranTest extends TestCase
{
    use RefreshDatabase;

    private function buatEvent(array $ubah = []): Event
    {
        return Event::create($ubah + [
            'title' => 'Seminar KEPL',
            'description' => 'Observability',
            'location' => 'SV UGM',
            'event_date' => '2027-01-10',
            'quota' => 100,
            'price' => 0,
        ]);
    }

    private function daftar(Event $event, string $email)
    {
        return $this->postJson("/api/events/{$event->id}/registrations", [
            'name' => 'Peserta',
            'email' => $email,
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Waktu dibekukan pada 9 Januari 2027 pukul 10.00 WIB.
        Carbon::setTestNow(Carbon::parse('2027-01-09 10:00', 'Asia/Jakarta'));
    }

    public function test_ac1_pendaftar_ke_3_ditolak_422_saat_kuota_2(): void
    {
        $event = $this->buatEvent(['quota' => 2]);

        $this->daftar($event, 'a@contoh.test')->assertStatus(201)->assertJson(['sisa_kuota' => 1]);
        $this->daftar($event, 'b@contoh.test')->assertStatus(201)->assertJson(['sisa_kuota' => 0]);
        $this->daftar($event, 'c@contoh.test')->assertStatus(422)->assertJsonValidationErrors('event');

        $this->assertDatabaseCount('registrations', 2);
    }

    public function test_ac2_email_yang_sama_ditolak_422_hanya_pada_event_yang_sama(): void
    {
        $event = $this->buatEvent();
        $eventLain = $this->buatEvent(['title' => 'Workshop Docker']);

        $this->daftar($event, 'budi@contoh.test')->assertStatus(201);
        $this->daftar($event, 'BUDI@contoh.test')->assertStatus(422)->assertJsonValidationErrors('email');
        $this->daftar($eventLain, 'budi@contoh.test')->assertStatus(201);
    }

    public function test_ac3_pendaftaran_ditutup_mulai_hari_acara_menurut_wib(): void
    {
        $event = $this->buatEvent(['event_date' => '2027-01-10']);

        Carbon::setTestNow(Carbon::parse('2027-01-09 23:59', 'Asia/Jakarta'));
        $this->daftar($event, 'tepat@contoh.test')->assertStatus(201);

        // Pukul 00.00 WIB masih tanggal 9 menurut UTC, tetapi harus sudah ditutup.
        Carbon::setTestNow(Carbon::parse('2027-01-10 00:00', 'Asia/Jakarta'));
        $this->daftar($event, 'telat@contoh.test')->assertStatus(422)->assertJsonValidationErrors('event');
    }

    public function test_ac4_event_yang_punya_pendaftar_tidak_bisa_dihapus(): void
    {
        $event = $this->buatEvent();
        Registration::create(['event_id' => $event->id, 'name' => 'Budi', 'email' => 'budi@contoh.test']);

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->deleteJson("/api/events/{$event->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('events', ['id' => $event->id]);
    }
}