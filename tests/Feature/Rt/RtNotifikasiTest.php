<?php

namespace Tests\Feature\Rt;

use App\Models\Notifikasi;
use App\Models\User;
use Database\Seeders\RtTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RtNotifikasiTest extends TestCase
{
    use RefreshDatabase;

    private User $rt1;

    private User $rt2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RtTestSeeder::class);
        $this->rt1 = User::where('email', 'rt1@sigap.test')->firstOrFail();
        $this->rt2 = User::where('email', 'rt2@sigap.test')->firstOrFail();
    }

    public function test_rt_can_list_filter_and_mark_own_notifications_read(): void
    {
        $this->actingAs($this->rt1)
            ->get(route('rt.notifikasi.index'))
            ->assertOk()
            ->assertSee('Laporan Baru di RT 01');

        $notif = Notifikasi::where('user_id', $this->rt1->id)->whereNull('read_at')->firstOrFail();

        $this->actingAs($this->rt1)
            ->post(route('rt.notifikasi.read', $notif))
            ->assertRedirect();

        $this->assertNotNull($notif->fresh()->read_at);

        $this->actingAs($this->rt1)
            ->post(route('rt.notifikasi.read-all'))
            ->assertRedirect();

        $this->assertSame(0, Notifikasi::where('user_id', $this->rt1->id)->whereNull('read_at')->count());
    }

    public function test_rt_cannot_mark_other_rt_notifications_as_read(): void
    {
        $rt2Notif = Notifikasi::where('user_id', $this->rt2->id)->firstOrFail();

        $this->actingAs($this->rt1)
            ->post(route('rt.notifikasi.read', $rt2Notif))
            ->assertForbidden();
    }

    public function test_rt_notifikasi_unread_filter_excludes_read_items(): void
    {
        $notif = Notifikasi::where('user_id', $this->rt1->id)->firstOrFail();
        $notif->update(['read_at' => now()]);

        $this->actingAs($this->rt1)
            ->get(route('rt.notifikasi.index', ['filter' => 'unread']))
            ->assertOk()
            ->assertViewHas('notifikasi', fn ($paginator) => $paginator->total() === 1)
            ->assertViewHas('unreadCount', 1);

        $unread = Notifikasi::where('user_id', $this->rt1->id)->whereNull('read_at')->firstOrFail();
        $this->actingAs($this->rt1)
            ->get(route('rt.notifikasi.show', $unread))
            ->assertRedirect();
        $this->assertNotNull($unread->fresh()->read_at);

        $this->actingAs($this->rt1)
            ->delete(route('rt.notifikasi.destroy', $unread))
            ->assertRedirect();
        $this->assertNull(Notifikasi::find($unread->id));
    }
}
