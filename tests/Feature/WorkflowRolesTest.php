<?php

use App\Enums\ComplaintStatus;
use App\Livewire\Admin\Complaints\Show as AdminComplaintShow;
use App\Livewire\SuperAdmin\Complaints\Show as SuperAdminComplaintShow;
use App\Livewire\SuperAdmin\Users\Index;
use App\Models\ActivityLog;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function workflowUser(array $attributes = []): User
{
    $user = User::factory()->create($attributes);
    $user->forceFill(['email_verified_at' => now()])->save();

    return $user;
}

test('each role is redirected to its own dashboard', function (array $attributes, string $routeName) {
    $this->actingAs(workflowUser($attributes));

    $this->get(route('beranda'))->assertRedirect(route($routeName));
})->with([
    'superadmin' => [['role' => User::ROLE_SUPERADMIN], 'superadmin.dashboard'],
    'admin' => [['role' => User::ROLE_ADMIN], 'admin.dashboard'],
    'pelapor' => [[], 'pelapor.dashboard'],
]);

test('internal users are redirected away from the student dashboard', function (string $role, string $routeName) {
    $this->actingAs(workflowUser(['role' => $role]));

    $this->get(route('dashboard'))->assertRedirect(route($routeName));
})->with([
    'superadmin' => [User::ROLE_SUPERADMIN, 'superadmin.dashboard'],
    'admin' => [User::ROLE_ADMIN, 'admin.dashboard'],
]);

test('panel dashboards are protected from other roles', function () {
    $superadmin = workflowUser(['role' => User::ROLE_SUPERADMIN]);
    $admin = workflowUser(['role' => User::ROLE_ADMIN]);
    $pelapor = workflowUser();

    $this->actingAs($superadmin);
    $this->get(route('superadmin.dashboard'))->assertOk();
    $this->get(route('admin.dashboard'))->assertOk();

    $this->actingAs($admin);
    $this->get(route('admin.dashboard'))->assertOk();
    $this->get(route('superadmin.dashboard'))->assertForbidden();

    $this->actingAs($pelapor);
    $this->get(route('admin.dashboard'))->assertForbidden();
    $this->get(route('superadmin.dashboard'))->assertForbidden();
});

test('superadmin pages render for superadmin', function () {
    $superadmin = workflowUser(['role' => User::ROLE_SUPERADMIN]);
    $complaint = Complaint::factory()->create();

    $this->actingAs($superadmin);

    $this->get(route('superadmin.dashboard'))->assertOk();
    $this->get(route('superadmin.complaints.index'))->assertOk();
    $this->get(route('superadmin.complaints.show', $complaint))->assertOk();
    $this->get(route('superadmin.users.index'))->assertOk();
    $this->get(route('superadmin.logs.index'))->assertOk();
});

test('superadmin can create an admin account', function () {
    $superadmin = workflowUser(['role' => User::ROLE_SUPERADMIN]);

    $this->actingAs($superadmin);

    Livewire::test(Index::class)
        ->call('openCreate')
        ->set('name', 'Admin Baru')
        ->set('email', 'admin.baru@unpam.ac.id')
        ->set('password', 'password123')
        ->set('password_confirmation', 'password123')
        ->set('formRole', User::ROLE_ADMIN)
        ->set('bidang', 'Sarana & Prasarana')
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('users', [
        'email' => 'admin.baru@unpam.ac.id',
        'role' => User::ROLE_ADMIN,
        'bidang' => 'Sarana & Prasarana',
    ]);

    $this->assertDatabaseHas('activity_logs', [
        'action' => ActivityLog::ACTION_USER_CREATED,
        'actor_role' => User::ROLE_SUPERADMIN,
    ]);
});

test('an admin can verify a complaint and add a response', function () {
    $admin = workflowUser(['role' => User::ROLE_ADMIN]);
    $student = workflowUser();

    $complaint = Complaint::factory()->create([
        'user_id' => $student->id,
        'status' => ComplaintStatus::Baru,
    ]);

    $this->actingAs($admin);

    Livewire::test(AdminComplaintShow::class, ['complaint' => $complaint])
        ->set('status', ComplaintStatus::Diverifikasi->value)
        ->set('priority', 'tinggi')
        ->set('message', 'Laporan telah diverifikasi dan akan ditangani admin.')
        ->call('update')
        ->assertHasNoErrors();

    $complaint->refresh();

    expect($complaint->status)->toBe(ComplaintStatus::Diverifikasi)
        ->and($complaint->priority->value)->toBe('tinggi');

    $this->assertDatabaseHas('complaint_updates', [
        'complaint_id' => $complaint->id,
        'user_id' => $admin->id,
        'status' => ComplaintStatus::Diverifikasi->value,
        'message' => 'Laporan telah diverifikasi dan akan ditangani admin.',
    ]);
});

test('an admin cannot directly mark a complaint as finished', function () {
    $admin = workflowUser(['role' => User::ROLE_ADMIN]);
    $complaint = Complaint::factory()->create(['status' => ComplaintStatus::Baru]);

    $this->actingAs($admin);

    Livewire::test(AdminComplaintShow::class, ['complaint' => $complaint])
        ->set('status', ComplaintStatus::Selesai->value)
        ->call('update')
        ->assertHasErrors('status');

    expect($complaint->refresh()->status)->toBe(ComplaintStatus::Baru);
});

test('an admin can save handling progress on their complaint', function () {
    $admin = workflowUser(['role' => User::ROLE_ADMIN]);
    $complaint = Complaint::factory()->create(['status' => ComplaintStatus::Diverifikasi]);

    $this->actingAs($admin);

    Livewire::test(AdminComplaintShow::class, ['complaint' => $complaint])
        ->set('catatan', 'Perbaikan sedang dikerjakan oleh tim sarana dan prasarana.')
        ->call('simpanProgres')
        ->assertHasNoErrors();

    $complaint->refresh();

    expect($complaint->status)->toBe(ComplaintStatus::Diproses)
        ->and($complaint->petugas_id)->toBe($admin->id)
        ->and($complaint->catatan_petugas)->toBe('Perbaikan sedang dikerjakan oleh tim sarana dan prasarana.');

    $this->assertDatabaseHas('complaint_updates', [
        'complaint_id' => $complaint->id,
        'user_id' => $admin->id,
        'status' => ComplaintStatus::Diproses->value,
    ]);
});

test('an admin can submit handling notes and proof for superadmin validation', function () {
    Storage::fake('local');

    $admin = workflowUser(['role' => User::ROLE_ADMIN]);
    $complaint = Complaint::factory()->create(['status' => ComplaintStatus::Diverifikasi]);

    $this->actingAs($admin);

    Livewire::test(AdminComplaintShow::class, ['complaint' => $complaint])
        ->set('catatan', 'Penggantian lampu telah selesai dan diuji menyala normal.')
        ->set('proof', UploadedFile::fake()->image('bukti-selesai.jpg'))
        ->call('ajukanValidasi')
        ->assertHasNoErrors();

    $complaint->refresh();

    expect($complaint->status)->toBe(ComplaintStatus::MenungguValidasi)
        ->and($complaint->catatan_petugas)->toBe('Penggantian lampu telah selesai dan diuji menyala normal.')
        ->and($complaint->bukti_selesai)->not->toBeNull();

    Storage::disk('local')->assertExists($complaint->bukti_selesai);

    $this->assertDatabaseHas('complaint_updates', [
        'complaint_id' => $complaint->id,
        'user_id' => $admin->id,
        'status' => ComplaintStatus::MenungguValidasi->value,
    ]);
});

test('a superadmin can validate a finished complaint', function () {
    $superadmin = workflowUser(['role' => User::ROLE_SUPERADMIN]);
    $admin = workflowUser(['role' => User::ROLE_ADMIN]);

    $complaint = Complaint::factory()->assignedTo($admin)->create([
        'status' => ComplaintStatus::MenungguValidasi,
        'catatan_petugas' => 'Perbaikan telah selesai dilakukan.',
    ]);

    $this->actingAs($superadmin);

    Livewire::test(SuperAdminComplaintShow::class, ['complaint' => $complaint])
        ->set('catatan', 'Hasil pekerjaan sesuai dan validasi disetujui.')
        ->call('validasi')
        ->assertHasNoErrors();

    expect($complaint->refresh()->status)->toBe(ComplaintStatus::Selesai);

    $this->assertDatabaseHas('complaint_updates', [
        'complaint_id' => $complaint->id,
        'user_id' => $superadmin->id,
        'status' => ComplaintStatus::Selesai->value,
    ]);

    $this->assertDatabaseHas('activity_logs', [
        'action' => ActivityLog::ACTION_COMPLAINT_VALIDATED,
        'actor_role' => User::ROLE_SUPERADMIN,
    ]);
});

test('a superadmin can return a complaint to the admin for revision', function () {
    $superadmin = workflowUser(['role' => User::ROLE_SUPERADMIN]);
    $admin = workflowUser(['role' => User::ROLE_ADMIN]);

    $complaint = Complaint::factory()->assignedTo($admin)->create([
        'status' => ComplaintStatus::MenungguValidasi,
    ]);

    $this->actingAs($superadmin);

    Livewire::test(SuperAdminComplaintShow::class, ['complaint' => $complaint])
        ->set('catatan', 'Bukti penyelesaian belum terlihat jelas, mohon unggah ulang.')
        ->call('kembalikan')
        ->assertHasNoErrors();

    expect($complaint->refresh()->status)->toBe(ComplaintStatus::Diproses);

    $this->assertDatabaseHas('complaint_updates', [
        'complaint_id' => $complaint->id,
        'user_id' => $superadmin->id,
        'status' => ComplaintStatus::Diproses->value,
    ]);
});

test('an admin cannot perform the final validation', function () {
    $admin = workflowUser(['role' => User::ROLE_ADMIN]);
    $complaint = Complaint::factory()->assignedTo($admin)->create([
        'status' => ComplaintStatus::MenungguValidasi,
    ]);

    $this->actingAs($admin)
        ->get(route('superadmin.complaints.show', $complaint))
        ->assertForbidden();
});

test('owners, admins, and superadmins can access complaint attachments', function () {
    Storage::fake('local');

    $owner = workflowUser();
    $other = workflowUser();
    $admin = workflowUser(['role' => User::ROLE_ADMIN]);
    $superadmin = workflowUser(['role' => User::ROLE_SUPERADMIN]);

    $complaint = Complaint::factory()->assignedTo($admin)->create(['user_id' => $owner->id]);
    $attachment = $complaint->attachments()->create([
        'path' => 'complaints/'.$complaint->id.'/bukti.jpg',
        'original_name' => 'bukti.jpg',
        'mime_type' => 'image/jpeg',
        'size' => 1024,
    ]);

    Storage::disk('local')->put($attachment->path, 'file-content');

    $url = route('complaints.attachment', [
        'complaint' => $complaint->ticket_number,
        'attachment' => $attachment->id,
    ]);

    $this->actingAs($owner)->get($url)->assertOk();
    $this->actingAs($admin)->get($url)->assertOk();
    $this->actingAs($superadmin)->get($url)->assertOk();
    $this->actingAs($other)->get($url)->assertForbidden();
});

test('admins and superadmins can export the complaint report as pdf', function () {
    $this->actingAs(workflowUser(['role' => User::ROLE_ADMIN]));
    $this->get(route('admin.complaints.export'))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $this->actingAs(workflowUser(['role' => User::ROLE_SUPERADMIN]));
    $this->get(route('superadmin.complaints.export'))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $this->actingAs(workflowUser());
    $this->get(route('admin.complaints.export'))->assertForbidden();
    $this->get(route('superadmin.complaints.export'))->assertForbidden();
});
