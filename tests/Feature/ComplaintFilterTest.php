<?php

namespace Tests\Feature;

use App\Models\Complaint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComplaintFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_complaint_list_hides_reporter_pii_and_shows_status_counts(): void
    {
        $waiting = Complaint::create([
            'name' => 'Pelapor Rahasia Satu',
            'phone' => '081111111111',
            'title' => 'Lampu Jalan Mati',
            'content' => 'Lampu jalan padam sejak tiga hari lalu.',
            'status' => 'Menunggu',
        ]);

        $done = Complaint::create([
            'name' => 'Pelapor Rahasia Dua',
            'phone' => '082222222222',
            'title' => 'Saluran Air Tersumbat',
            'content' => 'Drainase di depan kantor tersumbat sampah.',
            'status' => 'Selesai',
            'response' => 'Sudah dibersihkan oleh petugas kebersihan.',
        ]);

        $response = $this->get('/pengaduan');

        $response->assertOk()
            ->assertSee('Daftar Pengaduan')
            ->assertSee('Lampu Jalan Mati')
            ->assertSee('Saluran Air Tersumbat')
            ->assertSee('Sudah dibersihkan oleh petugas kebersihan.')
            ->assertDontSee('Pelapor Rahasia Satu')
            ->assertDontSee('Pelapor Rahasia Dua')
            ->assertDontSee('081111111111')
            ->assertDontSee('082222222222')
            ->assertDontSee($waiting->ticket_number)
            ->assertDontSee($done->ticket_number);
    }

    public function test_public_complaint_list_filters_by_status_and_activates_daftar_tab(): void
    {
        Complaint::create([
            'name' => 'Warga A',
            'phone' => '081234567890',
            'title' => 'Jalan Berlubang',
            'content' => 'Jalan lingkungan berlubang.',
            'status' => 'Menunggu',
        ]);

        Complaint::create([
            'name' => 'Warga B',
            'phone' => '081234567891',
            'title' => 'Pipa Air Bocor',
            'content' => 'Pipa distribusi air bersih bocor.',
            'status' => 'Diproses',
        ]);

        Complaint::create([
            'name' => 'Warga C',
            'phone' => '081234567892',
            'title' => 'Jembatan Rusak',
            'content' => 'Pagar jembatan kayu lapuk.',
            'status' => 'Selesai',
        ]);

        $response = $this->get('/pengaduan?status=Diproses');

        $response->assertOk()
            ->assertSee("activeTab: 'daftar'", false)
            ->assertSee('Pipa Air Bocor')
            ->assertDontSee('Jalan Berlubang')
            ->assertDontSee('Jembatan Rusak');
    }

    public function test_invalid_status_filter_falls_back_to_all_complaints(): void
    {
        Complaint::create([
            'name' => 'Warga D',
            'phone' => '081234567893',
            'title' => 'Sampah Menumpuk',
            'content' => 'Tempat pembuangan sementara penuh.',
            'status' => 'Menunggu',
        ]);

        $response = $this->get('/pengaduan?status=TidakValid');

        $response->assertOk()
            ->assertSee('Sampah Menumpuk');
    }
}
