<?php

namespace Tests\Feature;

use App\Models\EmailOtp;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class OtpAndSafemodeTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        if (file_exists(storage_path('framework/down'))) {
            Artisan::call('up');
        }

        parent::tearDown();
    }

    public function test_safemode_login_and_disable_maintenance_mode(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'password' => 'adminpassword123',
        ]);

        Artisan::call('down');
        $this->assertTrue(app()->isDownForMaintenance());

        // Regular routes return 503
        $this->get('/')->assertStatus(503);

        // /adm_001 and /admin are reachable during maintenance mode
        $this->get('/adm_001')->assertOk()->assertSee('Safemode');

        // Non-admin cannot log in to safemode
        $regularUser = User::factory()->create([
            'role' => UserRole::User,
            'password' => 'userpassword123',
        ]);
        $this->post('/adm_001/login', [
            'username' => $regularUser->username,
            'password' => 'userpassword123',
        ])->assertSessionHasErrors('username');

        // Admin can log in to safemode
        $this->post('/adm_001/login', [
            'username' => $admin->username,
            'password' => 'adminpassword123',
        ])->assertRedirect(route('safemode.index'));

        $this->assertAuthenticatedAs($admin);

        // Safemode dashboard shows disable button
        $this->get('/adm_001')
            ->assertOk()
            ->assertSee('Nonaktifkan Mode Pemeliharaan');

        // Disabling maintenance mode calls up, logs admin out, and redirects to /login
        $this->post('/adm_001/disable')
            ->assertRedirect(route('login'))
            ->assertSessionHas('success');

        $this->assertFalse(app()->isDownForMaintenance());
        $this->assertGuest();
    }

    public function test_forgot_password_otp_flow(): void
    {
        $user = User::factory()->create([
            'email' => 'pengguna@moneyrecord.test',
            'password' => 'oldpassword123',
        ]);

        // 1. Request OTP
        $this->post('/lupa-password', [
            'email' => 'pengguna@moneyrecord.test',
        ])->assertRedirect(route('password.otp'));

        $otpRecord = EmailOtp::where('email', 'pengguna@moneyrecord.test')
            ->where('action', EmailOtp::ACTION_PASSWORD_RESET)
            ->first();
        $this->assertNotNull($otpRecord);

        // 2. Submit wrong OTP
        $this->withSession(['reset_password_email' => 'pengguna@moneyrecord.test'])
            ->post('/lupa-password/otp', ['otp' => '000000'])
            ->assertSessionHasErrors('otp');

        // Generate known OTP code
        $code = EmailOtp::generate('pengguna@moneyrecord.test', EmailOtp::ACTION_PASSWORD_RESET);

        // 3. Submit valid OTP
        $this->withSession(['reset_password_email' => 'pengguna@moneyrecord.test'])
            ->post('/lupa-password/otp', ['otp' => $code])
            ->assertRedirect(route('password.reset.form'));

        // 4. Update password
        $this->withSession([
            'reset_password_email' => 'pengguna@moneyrecord.test',
            'reset_password_verified' => true,
        ])->post('/lupa-password/reset', [
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('success');

        // 5. User can log in with new password
        $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));
    }

    public function test_register_otp_flow(): void
    {
        // 1. Submit valid registration form
        $response = $this->post('/register', [
            'nama_lengkap' => 'Budi Santoso',
            'username' => 'budisantoso',
            'email' => 'budi@moneyrecord.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'agree_terms' => '1',
        ]);

        $response->assertRedirect(route('register.otp'));

        $otpRecord = EmailOtp::where('email', 'budi@moneyrecord.test')
            ->where('action', EmailOtp::ACTION_REGISTER)
            ->first();
        $this->assertNotNull($otpRecord);

        // Generate known code to verify
        $code = EmailOtp::generate('budi@moneyrecord.test', EmailOtp::ACTION_REGISTER, $otpRecord->payload);

        // 2. Verify with valid OTP
        $this->withSession(['register_email' => 'budi@moneyrecord.test'])
            ->post('/register/otp', ['otp' => $code])
            ->assertRedirect(route('register.success'));

        // User is now persisted in database
        $this->assertDatabaseHas('users', [
            'username' => 'budisantoso',
            'email' => 'budi@moneyrecord.test',
        ]);

        // 3. Success page renders countdown and direct login button
        $this->get('/register/sukses')
            ->assertOk()
            ->assertSee('Selamat akun kamu berhasil terdaftar, silahkan login')
            ->assertSee('Menuju ke Halaman Login');
    }

    public function test_dynamic_session_slug_is_generated_on_login(): void
    {
        $user = User::factory()->create(['password' => 'password123']);

        $response = $this->post('/login', [
            'username' => $user->username,
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($user);
        $sess = session('mrsess');
        $this->assertNotNull($sess);
        $this->assertStringStartsWith('mrsess_', $sess);

        // Authenticated routes inherit the active slug
        $url = route('dashboard');
        $this->assertStringContainsString($sess, $url);

        // Accessing routes with the session slug prefix renders successfully
        $this->actingAs($user)->get('/'.$sess.'/dashboard')->assertOk();
        $this->actingAs($user)->get('/'.$sess.'/transaksi')->assertOk();
    }

    public function test_register_username_validation_rules(): void
    {
        $base = [
            'nama_lengkap' => 'Budi Santoso',
            'email' => 'budirules@moneyrecord.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'agree_terms' => '1',
        ];

        // Rejects uppercase
        $this->post('/register', array_merge($base, ['username' => 'BudiSantoso']))
            ->assertSessionHasErrors('username');

        // Rejects spaces
        $this->post('/register', array_merge($base, ['username' => 'budi santoso']))
            ->assertSessionHasErrors('username');

        // Rejects forbidden symbols
        $this->post('/register', array_merge($base, ['username' => 'budi@santoso']))
            ->assertSessionHasErrors('username');

        $this->post('/register', array_merge($base, ['username' => 'budi#123']))
            ->assertSessionHasErrors('username');

        // Accepts lowercase + digits + _ - .
        $this->post('/register', array_merge($base, ['username' => 'budi_santoso-99.ok']))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('register.otp'));
    }
}
